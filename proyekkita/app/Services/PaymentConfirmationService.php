<?php

namespace App\Services;

use App\Enums\AgreementStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubmissionStatus;
use App\Models\Agreement;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Submission;
use App\Models\User;
use App\Support\AgreementPresenter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * [PBI-35 / FR-16] Kandidat melihat dan mengonfirmasi penerimaan pembayaran.
 * [PBI-36 / FR-16] Kandidat melaporkan pembayaran yang belum diterima.
 * Kesepakatan Selesai bila hasil disetujui DAN seluruh termin sudah dikonfirmasi.
 */
class PaymentConfirmationService
{
    /** Satu baris per termin dari setiap kesepakatan milik kandidat. */
    public function rows(User $candidate): Collection
    {
        $agreements = Agreement::query()
            ->whereIn('status', [AgreementStatus::Active, AgreementStatus::Completed, AgreementStatus::Cancelled])
            ->whereHas('application', fn ($q) => $q->where('candidate_profile_id', $candidate->candidateProfile?->id ?? 0))
            ->with(['application.project.paymentTerms', 'application.project.umkmProfile', 'payments'])
            ->orderByDesc('id')
            ->get();

        return $agreements->flatMap(function (Agreement $agreement) {
            $payments = $agreement->payments->keyBy('payment_term_id');

            return $agreement->application->project->paymentTerms
                ->sortByDesc('term_number')
                ->map(function ($term) use ($agreement, $payments) {
                    $payment = $payments->get($term->id);
                    $status = $payment?->status ?? PaymentStatus::Pending;

                    if ($status === PaymentStatus::Pending && $agreement->status === AgreementStatus::Cancelled) {
                        $status = PaymentStatus::Cancelled;
                    }

                    return [
                        'agreement' => $agreement,
                        'term' => $term,
                        'payment' => $payment,
                        'status' => $status,
                        'amount' => (float) ($payment?->amount ?? $term->amount),
                    ];
                });
        })->values();
    }

    /** @return array<string, array{total: float, count: int}> */
    public function summary(Collection $rows): array
    {
        return collect([PaymentStatus::Confirmed, PaymentStatus::Paid, PaymentStatus::Reported, PaymentStatus::Pending, PaymentStatus::Cancelled])
            ->mapWithKeys(function (PaymentStatus $status) use ($rows) {
                $matching = $rows->where('status', $status);

                return [$status->value => ['total' => $matching->sum('amount'), 'count' => $matching->count()]];
            })->all();
    }

    /** @throws InvalidArgumentException bila pembayaran tidak sedang menunggu konfirmasi */
    public function confirm(Payment $payment): Agreement
    {
        return DB::transaction(function () use ($payment) {
            // Kunci kesepakatan dulu agar konfirmasi bersamaan tidak saling terlewat.
            $agreement = Agreement::query()->whereKey($payment->agreement_id)->lockForUpdate()->firstOrFail();
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PaymentStatus::Paid) {
                throw new InvalidArgumentException('Pembayaran ini tidak sedang menunggu konfirmasi.');
            }

            $locked->update(['status' => PaymentStatus::Confirmed]);

            $agreement->load(['application.project.umkmProfile', 'application.candidateProfile']);

            Notification::create([
                'user_id' => $agreement->application->project->umkmProfile->user_id,
                'type' => 'payment_confirmed',
                'message' => sprintf(
                    '%s mengonfirmasi penerimaan pembayaran Termin %d sebesar %s.',
                    $agreement->application->candidateProfile?->full_name ?? 'Kandidat',
                    $locked->paymentTerm->term_number,
                    AgreementPresenter::rupiah($locked->amount)
                ),
                'related_type' => 'agreement',
                'related_id' => $agreement->id,
            ]);

            $this->completeIfFulfilled($agreement);

            return $agreement;
        });
    }

    /**
     * [PBI-36] Kandidat melaporkan bahwa dana belum diterima. Status menjadi "reported" beserta catatannya.
     *
     * @throws InvalidArgumentException bila pembayaran tidak sedang menunggu konfirmasi
     */
    public function report(Payment $payment, string $note): Agreement
    {
        return DB::transaction(function () use ($payment, $note) {
            $agreement = Agreement::query()->whereKey($payment->agreement_id)->lockForUpdate()->firstOrFail();
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PaymentStatus::Paid) {
                throw new InvalidArgumentException('Pembayaran ini tidak sedang menunggu konfirmasi.');
            }

            $locked->update([
                'status' => PaymentStatus::Reported,
                'candidate_note' => $note,
            ]);

            $agreement->load(['application.project.umkmProfile', 'application.candidateProfile']);

            Notification::create([
                'user_id' => $agreement->application->project->umkmProfile->user_id,
                'type' => 'payment_reported',
                'message' => sprintf(
                    '%s melaporkan pembayaran Termin %d sebesar %s belum diterima.',
                    $agreement->application->candidateProfile?->full_name ?? 'Kandidat',
                    $locked->paymentTerm->term_number,
                    AgreementPresenter::rupiah($locked->amount)
                ),
                'related_type' => 'agreement',
                'related_id' => $agreement->id,
            ]);

            return $agreement;
        });
    }

    /** Menandai kesepakatan Selesai bila syaratnya lengkap. Aman dipanggil berulang. */
    public function completeIfFulfilled(Agreement $agreement): bool
    {
        if ($agreement->status !== AgreementStatus::Active) {
            return false;
        }

        $latest = Submission::query()->where('agreement_id', $agreement->id)->orderByDesc('version_number')->first();

        if ($latest?->status !== SubmissionStatus::Approved) {
            return false;
        }

        $termIds = $agreement->application->project->paymentTerms()->pluck('id');
        $confirmed = $agreement->payments()
            ->where('status', PaymentStatus::Confirmed->value)
            ->whereIn('payment_term_id', $termIds)
            ->count();

        if ($termIds->isEmpty() || $confirmed < $termIds->count()) {
            return false;
        }

        $agreement->update(['status' => AgreementStatus::Completed]);

        return true;
    }
}