<?php

namespace App\Services;

use App\Models\Agreement;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\PaymentTerm;
use App\Support\AgreementHeader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class PaymentRecordingService
{
    /**
     * [PBI-34] UMKM mencatat pembayaran satu termin beserta bukti transfer. Status pembayaran menjadi Dibayar.
     *
     * @throws InvalidArgumentException bila kesepakatan tidak aktif, termin bukan milik proyeknya, atau termin sudah dibayar
     */
    public function recordTermPayment(
        Agreement $agreement,
        PaymentTerm $paymentTerm,
        array $data,
        ?UploadedFile $proofFile = null
    ): Payment {
        if (! $agreement->isActive()) {
            throw new InvalidArgumentException('Pembayaran termin hanya dapat dicatat pada kesepakatan yang berstatus aktif.');
        }

        if (! $paymentTerm->isPartOf($agreement)) {
            throw new InvalidArgumentException('Termin yang dipilih tidak termasuk dalam proyek kesepakatan ini.');
        }

        return DB::transaction(function () use ($agreement, $paymentTerm, $data, $proofFile) {
            $existing = Payment::query()
                ->where('agreement_id', $agreement->id)
                ->where('payment_term_id', $paymentTerm->id)
                ->lockForUpdate()
                ->first();

            if ($existing?->isSettled()) {
                throw new InvalidArgumentException('Termin ini sudah tercatat dibayar atau sudah dikonfirmasi.');
            }

            $payload = $paymentTerm->paidPayload($agreement, $data)
                + ['proof_file' => $this->storeProof($agreement, $existing, $proofFile)];

            if ($existing) {
                $existing->update($payload);
                $payment = $existing->fresh();
            } else {
                $payment = Payment::query()->create($payload);
            }

            Notification::create([
                'user_id' => AgreementHeader::party($agreement, false)['user_id'],
                'type' => 'payment_recorded',
                'message' => "UMKM mencatat pembayaran Termin {$paymentTerm->term_number}. Silakan konfirmasi penerimaannya.",
                'related_type' => 'agreement',
                'related_id' => $agreement->id,
            ]);

            return $payment;
        });
    }

    /** Menyimpan bukti transfer baru (bukti lama dihapus), atau mempertahankan bukti lama kalau tidak ada unggahan. */
    private function storeProof(Agreement $agreement, ?Payment $existing, ?UploadedFile $proofFile): ?string
    {
        $proofPath = $existing?->proof_file;

        if (! $proofFile instanceof UploadedFile) {
            return $proofPath;
        }

        if ($proofPath && Storage::disk('public')->exists($proofPath)) {
            Storage::disk('public')->delete($proofPath);
        }

        return $proofFile->store("bukti-pembayaran/agreement-{$agreement->id}", 'public');
    }
}