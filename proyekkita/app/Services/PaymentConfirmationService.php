<?php

namespace App\Services;

use App\Enums\AgreementStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubmissionStatus;
use App\Models\Agreement;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\PaymentTerm;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use App\Support\AgreementHeader;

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
                ->map(fn (PaymentTerm $term) => $term->rowFor($agreement, $payments->get($term->id)));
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
            [$agreement, $locked] = $this->lockAwaitingPayment($payment);

            $locked->update(['status' => PaymentStatus::Confirmed]);
            $this->notifyUmkm($agreement, 'payment_confirmed', 'mengonfirmasi penerimaan pembayaran '.$locked->termLabel());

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
            [$agreement, $locked] = $this->lockAwaitingPayment($payment);

            $locked->update(['status' => PaymentStatus::Reported, 'candidate_note' => $note]);
            $this->notifyUmkm($agreement, 'payment_reported', 'melaporkan pembayaran '.$locked->termLabel().' belum diterima');

            return $agreement;
        });
    }

    /**
     * Mengunci kesepakatan dan pembayaran agar konfirmasi atau laporan bersamaan tidak saling terlewat.
     *
     * @return array{0: Agreement, 1: Payment}
     *
     * @throws InvalidArgumentException bila pembayaran tidak sedang menunggu konfirmasi
     */
    private function lockAwaitingPayment(Payment $payment): array
    {
        $agreement = Agreement::query()->whereKey($payment->agreement_id)->lockForUpdate()->firstOrFail();
        $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

        if ($locked->status !== PaymentStatus::Paid) {
            throw new InvalidArgumentException('Pembayaran ini tidak sedang menunggu konfirmasi.');
        }

        return [$agreement, $locked];
    }

    /** Notifikasi ke UMKM pemilik proyek: "{nama kandidat} {aksi}." */
    private function notifyUmkm(Agreement $agreement, string $type, string $aksi): void
    {
        Notification::create([
            'user_id' => AgreementHeader::party($agreement, true)['user_id'],
            'type' => $type,
            'message' => AgreementHeader::party($agreement, false)['name'].' '.$aksi.'.',
            'related_type' => 'agreement',
            'related_id' => $agreement->id,
        ]);
    }

    /** Menandai kesepakatan Selesai bila syaratnya lengkap. Aman dipanggil berulang. */
    public function completeIfFulfilled(Agreement $agreement): bool
    {
        if ($agreement->status !== AgreementStatus::Active
            || ! $this->latestSubmissionApproved($agreement)
            || ! $this->allTermsConfirmed($agreement)) {
            return false;
        }

        $agreement->update(['status' => AgreementStatus::Completed]);

        return true;
    }

    private function latestSubmissionApproved(Agreement $agreement): bool
    {
        $latest = Submission::query()->where('agreement_id', $agreement->id)->orderByDesc('version_number')->first();

        return $latest?->status === SubmissionStatus::Approved;
    }

    private function allTermsConfirmed(Agreement $agreement): bool
    {
        $termIds = $agreement->application->project->paymentTerms()->pluck('id');
        $confirmed = $agreement->payments()
            ->where('status', PaymentStatus::Confirmed->value)
            ->whereIn('payment_term_id', $termIds)
            ->count();

        return $termIds->isNotEmpty() && $confirmed >= $termIds->count();
    }
}
