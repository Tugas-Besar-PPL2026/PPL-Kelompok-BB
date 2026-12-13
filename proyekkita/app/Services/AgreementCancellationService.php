<?php

namespace App\Services;

use App\Enums\AgreementStatus;
use App\Enums\ApplicationStatus;
use App\Enums\CancellationStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\AgreementNotAllowedException;
use App\Models\Agreement;
use App\Models\AgreementCancellation;
use App\Models\Application;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * [PBI-27, PBI-28 / FR-12] Pembatalan kesepakatan pekerjaan oleh UMKM atau kandidat.
 *
 * PBI-27 — request():
 *   - Hanya kesepakatan berstatus Aktif yang dapat diajukan pembatalannya.
 *   - Alasan wajib diisi. Sistem mencatat siapa yang mengajukan (requested_by) dan waktunya (created_at).
 *   - Dalam satu waktu hanya boleh ada SATU permintaan yang menunggu tanggapan.
 *   - Status kesepakatan TIDAK berubah saat diajukan: pembatalan baru sah setelah pihak lain menyetujui.
 *
 * PBI-28 — approve() / reject():
 *   - Hanya pihak LAIN (bukan pengaju) yang dapat menanggapi, dan hanya selama permintaan masih Menunggu.
 *   - Disetujui : permintaan -> Disetujui, kesepakatan -> Dibatalkan, termin yang belum dibayar -> Dibatalkan,
 *                 lamaran -> Dibatalkan (agar kuota proyek kembali tersedia). Riwayat progres, penyerahan,
 *                 dan pembayaran yang sudah tercatat tidak dihapus.
 *   - Ditolak   : permintaan -> Ditolak dengan catatan, kesepakatan tetap Aktif dan pekerjaan berlanjut.
 *
 * Semua perubahan memakai transaksi + lockForUpdate, sehingga dua permintaan/tanggapan bersamaan
 * (misalnya dari dua tab) tidak saling menimpa. Pihak lain diberi notifikasi di dalam aplikasi.
 */
class AgreementCancellationService
{
    public const NOT_ACTIVE_MESSAGE = 'Pembatalan hanya dapat diajukan untuk kesepakatan yang berstatus Aktif.';
    /** [PBI-27 / TC-PBI27-007, 017] Pesan penolakan pengajuan menurut status kesepakatan. */
    public const NOT_YET_ACTIVE_MESSAGE = 'Kesepakatan belum aktif sehingga belum dapat dibatalkan.';
    public const REJECTED_MESSAGE = 'Kesepakatan ditolak sehingga tidak perlu dibatalkan.';
    public const COMPLETED_MESSAGE = 'Kesepakatan sudah selesai dan tidak dapat dibatalkan.';
    public const CANCELLED_MESSAGE = 'Kesepakatan sudah dibatalkan.';
    public const ALREADY_PENDING_MESSAGE = 'Masih ada pengajuan pembatalan yang menunggu tanggapan.';
    /** [PBI-27 / TC-PBI27-018] Penyimpanan gagal di tengah transaksi (seluruh perubahan dibatalkan). */
    public const SAVE_FAILED_MESSAGE = 'Pengajuan pembatalan gagal disimpan. Silakan coba lagi.';
    public const REASON_REQUIRED_MESSAGE = 'Alasan pembatalan wajib diisi.';
    public const NOTHING_PENDING_MESSAGE = 'Tidak ada permintaan pembatalan yang menunggu tanggapan.';
    public const OWN_REQUEST_MESSAGE = 'Anda tidak dapat menanggapi permintaan pembatalan yang Anda ajukan sendiri.';
    public const NOTE_REQUIRED_MESSAGE = 'Catatan tanggapan wajib diisi saat menolak pembatalan.';
    /** [PBI-28 / TC-PBI28-006, 007] Pengajuan yang sudah disetujui/ditolak tidak dapat ditanggapi lagi. */
    public const ALREADY_RESPONDED_MESSAGE = 'Pengajuan pembatalan ini sudah ditanggapi.';
    /** [PBI-28 / TC-PBI28-001, 004] Pesan berhasil setelah menanggapi. */
    public const APPROVED_MESSAGE = 'Pembatalan disetujui. Kesepakatan sekarang berstatus Dibatalkan.';
    public const REJECTED_RESPONSE_MESSAGE = 'Pembatalan ditolak. Kesepakatan tetap Aktif.';

    public const HISTORY_NOTE = 'Kesepakatan dibatalkan atas persetujuan kedua pihak.';

    /** [PBI-27] Mengajukan pembatalan kesepakatan. */
    public function request(User $user, Agreement $agreement, string $reason): AgreementCancellation
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new AgreementNotAllowedException(self::REASON_REQUIRED_MESSAGE);
        }

        $cancellation = DB::transaction(function () use ($user, $agreement, $reason) {
            $locked = $this->lockAgreement($agreement);

            // Status dibaca ulang dari baris yang dikunci, sehingga perubahan status saat dialog terbuka ikut terdeteksi.
            if ($message = $this->notActiveMessage($locked->status)) {
                throw new AgreementNotAllowedException($message);
            }

            $hasPending = AgreementCancellation::query()
                ->where('agreement_id', $locked->id)
                ->where('status', CancellationStatus::Pending->value)
                ->lockForUpdate()
                ->exists();

            if ($hasPending) {
                throw new AgreementNotAllowedException(self::ALREADY_PENDING_MESSAGE);
            }

            $cancellation = AgreementCancellation::create([
                'agreement_id' => $locked->id,
                'requested_by' => $user->id,
                'reason' => $reason,
                'status' => CancellationStatus::Pending,
            ]);

            $this->notify(
                $this->counterpartUserId($locked, $user),
                'cancellation_requested',
                $this->partyName($locked, $user).' mengajukan pembatalan kesepakatan proyek '.$locked->application->project?->title.'.',
                $locked->id,
            );

            return $cancellation;
        });

        return $cancellation;
    }

    /** [PBI-28] Pihak lain menyetujui pembatalan $cancellation (null = pengajuan yang sedang menunggu). */
    public function approve(User $user, Agreement $agreement, ?string $note = null, ?AgreementCancellation $target = null): AgreementCancellation
    {
        return DB::transaction(function () use ($user, $agreement, $note, $target) {
            [$locked, $cancellation] = $this->lockPendingFor($user, $agreement, $target);

            $cancellation->status = CancellationStatus::Approved;
            $cancellation->response_note = $this->clean($note);
            $cancellation->responded_at = now();
            $cancellation->save();

            $locked->status = AgreementStatus::Cancelled;
            $locked->save();

            // Termin yang belum dibayar ikut gugur. Termin yang sudah dibayar/dikonfirmasi/dilaporkan tetap apa adanya.
            Payment::query()
                ->where('agreement_id', $locked->id)
                ->where('status', PaymentStatus::Pending->value)
                ->update(['status' => PaymentStatus::Cancelled->value]);

            // Lamaran tidak lagi dihitung sebagai "Diterima", sehingga kuota proyek kembali tersedia.
            $application = Application::query()->whereKey($locked->application_id)->lockForUpdate()->first();
            if ($application && $application->status === ApplicationStatus::Accepted) {
                $application->status = ApplicationStatus::Cancelled;
                $application->save();
                $application->statusHistories()->create([
                    'status' => ApplicationStatus::Cancelled,
                    'note' => self::HISTORY_NOTE,
                    'changed_at' => now(),
                ]);
            }

            // [TC-PBI28-002, 010] "{nama penanggap} menyetujui pembatalan kesepakatan proyek {judul}."
            $this->notify(
                (int) $cancellation->requested_by,
                'cancellation_approved',
                $this->partyName($locked, $user).' menyetujui pembatalan kesepakatan proyek '.$locked->application->project?->title.'.',
                $locked->id,
            );

            return $cancellation;
        });
    }

    /** [PBI-28] Pihak lain menolak pembatalan $cancellation (null = pengajuan yang sedang menunggu); kesepakatan tetap Aktif. */
    public function reject(User $user, Agreement $agreement, string $note, ?AgreementCancellation $target = null): AgreementCancellation
    {
        $note = trim($note);
        if ($note === '') {
            throw new AgreementNotAllowedException(self::NOTE_REQUIRED_MESSAGE);
        }

        return DB::transaction(function () use ($user, $agreement, $note, $target) {
            [$locked, $cancellation] = $this->lockPendingFor($user, $agreement, $target);

            $cancellation->status = CancellationStatus::Rejected;
            $cancellation->response_note = $note;
            $cancellation->responded_at = now();
            $cancellation->save();

            // [TC-PBI28-010] "{nama penanggap} menolak pembatalan kesepakatan proyek {judul}."
            $this->notify(
                (int) $cancellation->requested_by,
                'cancellation_rejected',
                $this->partyName($locked, $user).' menolak pembatalan kesepakatan proyek '.$locked->application->project?->title.'.',
                $locked->id,
            );

            return $cancellation;
        });
    }

    /** [PBI-27] Pesan bila kesepakatan tidak dapat diajukan pembatalannya; null bila status Aktif. */
    public function notActiveMessage(AgreementStatus $status): ?string
    {
        return match ($status) {
            AgreementStatus::Active => null,
            AgreementStatus::Draft, AgreementStatus::Sent => self::NOT_YET_ACTIVE_MESSAGE,
            AgreementStatus::Rejected => self::REJECTED_MESSAGE,
            AgreementStatus::Completed => self::COMPLETED_MESSAGE,
            AgreementStatus::Cancelled => self::CANCELLED_MESSAGE,
        };
    }

    /** Nama pihak LAIN dari sudut pandang $user (UMKM -> nama kandidat, kandidat -> nama usaha UMKM). */
    public function counterpartName(Agreement $agreement, User $user): string
    {
        $agreement->loadMissing(['application.candidateProfile', 'application.project.umkmProfile']);

        return $user->isUmkm()
            ? (string) ($agreement->application->candidateProfile?->full_name ?? 'Kandidat')
            : (string) ($agreement->application->project?->umkmProfile?->business_name ?? 'UMKM');
    }

    /** Pengguna ini adalah pihak lain yang perlu menanggapi permintaan pembatalan yang menunggu. */
    public function canRespond(User $user, Agreement $agreement): bool
    {
        $pending = $agreement->pendingCancellation;

        return $pending !== null
            && $agreement->status === AgreementStatus::Active
            && ! $pending->isRequestedBy($user);
    }

    /** Nama pihak untuk ditampilkan (nama usaha UMKM atau nama lengkap kandidat). */
    public function partyName(Agreement $agreement, User $user): string
    {
        $agreement->loadMissing(['application.candidateProfile', 'application.project.umkmProfile']);

        return $user->isUmkm()
            ? (string) ($agreement->application->project?->umkmProfile?->business_name ?? 'UMKM')
            : (string) ($agreement->application->candidateProfile?->full_name ?? 'Kandidat');
    }

    /** ID pengguna pihak lain dalam kesepakatan. */
    public function counterpartUserId(Agreement $agreement, User $user): ?int
    {
        $agreement->loadMissing(['application.candidateProfile', 'application.project.umkmProfile']);

        $id = $user->isUmkm()
            ? $agreement->application->candidateProfile?->user_id
            : $agreement->application->project?->umkmProfile?->user_id;

        return $id !== null ? (int) $id : null;
    }

    private function lockAgreement(Agreement $agreement): Agreement
    {
        return Agreement::query()->whereKey($agreement->getKey())->lockForUpdate()->firstOrFail();
    }

    /** @return array{0: Agreement, 1: AgreementCancellation} */
    private function lockPendingFor(User $user, Agreement $agreement, ?AgreementCancellation $target = null): array
    {
        $locked = $this->lockAgreement($agreement);

        // Status pengajuan dibaca ulang dari baris yang dikunci: tanggapan lain yang tersimpan lebih dulu
        // (mis. dari tab/proses lain) membuat tanggapan ini ditolak (TC-PBI28-006, 007).
        if ($target !== null) {
            $cancellation = AgreementCancellation::query()
                ->whereKey($target->getKey())
                ->where('agreement_id', $locked->id)
                ->lockForUpdate()
                ->first();

            if ($cancellation && $cancellation->status !== CancellationStatus::Pending) {
                throw new AgreementNotAllowedException(self::ALREADY_RESPONDED_MESSAGE);
            }
        } else {
            $cancellation = AgreementCancellation::query()
                ->where('agreement_id', $locked->id)
                ->where('status', CancellationStatus::Pending->value)
                ->lockForUpdate()
                ->latest('id')
                ->first();
        }

        if (! $cancellation || $locked->status !== AgreementStatus::Active) {
            throw new AgreementNotAllowedException(self::NOTHING_PENDING_MESSAGE);
        }

        if ($cancellation->isRequestedBy($user)) {
            throw new AgreementNotAllowedException(self::OWN_REQUEST_MESSAGE);
        }

        return [$locked, $cancellation];
    }

    private function clean(?string $text): ?string
    {
        $text = trim((string) $text);

        return $text === '' ? null : $text;
    }

    private function notify(?int $userId, string $type, string $message, int $agreementId): void
    {
        if ($userId === null) {
            return;
        }

        Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'message' => mb_substr($message, 0, 255),
            'related_type' => 'agreement',
            'related_id' => $agreementId,
        ]);
    }
}
