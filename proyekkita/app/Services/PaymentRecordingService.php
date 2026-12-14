<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Agreement;
use App\Models\Payment;
use App\Models\PaymentTerm;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class PaymentRecordingService
{
    public function recordTermPayment(
        Agreement $agreement,
        PaymentTerm $paymentTerm,
        array $data,
        ?UploadedFile $proofFile = null
    ): Payment {
        if (! $agreement->isActive()) {
            throw new InvalidArgumentException('Pembayaran termin hanya dapat dicatat pada kesepakatan yang berstatus aktif.');
        }

        $projectId = $agreement->application?->project_id;
        if (! $projectId || (int) $paymentTerm->project_id !== (int) $projectId) {
            throw new InvalidArgumentException('Termin yang dipilih tidak termasuk dalam proyek kesepakatan ini.');
        }

        return DB::transaction(function () use ($agreement, $paymentTerm, $data, $proofFile) {
            $existing = Payment::query()
                ->where('agreement_id', $agreement->id)
                ->where('payment_term_id', $paymentTerm->id)
                ->lockForUpdate()
                ->first();

            if ($existing && in_array($existing->status, [PaymentStatus::Paid, PaymentStatus::Confirmed], true)) {
                throw new InvalidArgumentException('Termin ini sudah tercatat dibayar atau sudah dikonfirmasi.');
            }

            $proofPath = $existing?->proof_file;
            if ($proofFile instanceof UploadedFile) {
                if ($proofPath && Storage::disk('public')->exists($proofPath)) {
                    Storage::disk('public')->delete($proofPath);
                }
                $proofPath = $proofFile->store("bukti-pembayaran/agreement-{$agreement->id}", 'public');
            }

            $payload = [
                'agreement_id' => $agreement->id,
                'payment_term_id' => $paymentTerm->id,
                'amount' => $paymentTerm->amount,
                'status' => PaymentStatus::Paid,
                'paid_at' => $data['paid_at'],
                'reference_number' => $data['reference_number'] ?? null,
                'proof_file' => $proofPath,
                'candidate_note' => null,
            ];

            if ($existing) {
                $existing->update($payload);
                return $existing->fresh();
            }

            return Payment::query()->create($payload);
        });
    }
}