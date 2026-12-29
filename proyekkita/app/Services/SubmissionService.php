<?php

namespace App\Services;

use App\Enums\AgreementStatus;
use App\Enums\SubmissionStatus;
use App\Exceptions\SubmissionNotAllowedException;
use App\Models\Agreement;
use App\Models\Submission;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * [PBI-31 / FR-14] Logika bisnis penyerahan hasil pekerjaan dan riwayat versi.
 *
 * Aturan yang dijalankan saat penyerahan dikirim (submit), berurutan:
 *  1. Kesepakatan berstatus Aktif (dibaca ulang dengan penguncian baris).            BR-31-03
 *  2. Kesepakatan belum memiliki penyerahan (PBI-31 = penyerahan pertama).          BR-31-04
 *  3. Nomor versi = MAX(version_number) + 1, status awal Menunggu Tinjauan.         BR-31-09, BR-31-10
 *  4. Berkas disimpan di disk privat; dibersihkan bila penyimpanan gagal.            BR-31-12, BR-31-13
 *
 * Dipakai ulang oleh PBI-32 (history(), revisionsUsed()) dan PBI-33 (submit() untuk versi perbaikan:
 * submissionBlockReason() mengizinkan versi baru bila versi terakhir berstatus Perlu Revisi).
 * Penyimpanan berkas ada di SubmissionFileService, data tampilan halaman ada di App\Support\SubmissionPresenter.
 */
class SubmissionService
{
    public const MSG_FAILED = 'Hasil pekerjaan gagal disimpan. Silakan coba lagi.';

    public const MSG_APPROVED = 'Hasil pekerjaan sudah disetujui UMKM. Penyerahan baru tidak diperlukan.';

    public function __construct(private SubmissionFileService $files) {}

    // ------------------------------------------------------------------
    // Penyerahan
    // ------------------------------------------------------------------

    /**
     * Menyimpan penyerahan hasil pekerjaan. Dibungkus transaksi dan mengunci baris kesepakatan agar dua request
     * bersamaan tidak menghasilkan nomor versi ganda. Unique index submissions_unique_1 menjadi pengaman terakhir.
     *
     * @throws SubmissionNotAllowedException bila aturan bisnis tidak terpenuhi atau penyimpanan gagal
     */
    public function submit(
        Agreement $agreement,
        string $description,
        ?string $resultLink,
        ?UploadedFile $file,
        ?int $previousId = null
    ): Submission
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($agreement, $description, $resultLink, $file, $previousId, &$storedPath) {
                $locked = Agreement::query()->whereKey($agreement->getKey())->lockForUpdate()->firstOrFail();

                $this->ensureCanSubmit($locked, $previousId);
                $version = $this->nextVersion($locked);

                if ($file !== null) {
                    $storedPath = $this->files->storeFile($locked, $version, $file);
                }

                return Submission::create([
                    'agreement_id' => $locked->id,
                    'version_number' => $version,
                    'file_path' => $storedPath,
                    'result_link' => $resultLink,
                    'description' => $description,
                    'status' => SubmissionStatus::Submitted,
                    'submitted_at' => now(),
                ]);
            });
        } catch (SubmissionNotAllowedException $e) {
            $this->files->discardFile($storedPath);

            throw $e;
        } catch (UniqueConstraintViolationException) {
            // Request lain menyimpan versi yang sama lebih dulu: tampilkan alasan sesuai keadaan terbaru.
            $this->files->discardFile($storedPath);
            $this->ensureCanSubmit($agreement->fresh());

            throw new SubmissionNotAllowedException(self::MSG_FAILED);
        } catch (Throwable $e) {
            $this->files->discardFile($storedPath);
            report($e);

            throw new SubmissionNotAllowedException(self::MSG_FAILED, 0, $e);
        }
    }

    /** @throws SubmissionNotAllowedException */
    public function ensureCanSubmit(Agreement $agreement, ?int $previousId = null): void
    {
        $latest = $this->latest($agreement);
        $reason = $this->agreementBlockReason($agreement) ?? $this->submissionBlockReason($latest);
        if ($reason !== null) {
            throw new SubmissionNotAllowedException($reason);
        }

        // Form lama di tab lain tidak boleh menjawab permintaan revisi yang lebih baru.
        if ($previousId !== null && (int) $latest?->id !== $previousId) {
            throw new SubmissionNotAllowedException(
                'Versi sudah berubah. Baca catatan terbaru sebelum mengirim perbaikan.'
            );
        }
    }

    /** BR-31-03: alasan kesepakatan tidak menerima penyerahan, atau null bila Aktif. */
    public function agreementBlockReason(Agreement $agreement): ?string
    {
        return match ($agreement->status) {
            AgreementStatus::Active => null,
            AgreementStatus::Draft, AgreementStatus::Sent => 'Kesepakatan belum aktif. Hasil pekerjaan dapat diserahkan setelah kesepakatan disetujui.',
            AgreementStatus::Rejected => 'Kesepakatan ditolak sehingga hasil pekerjaan tidak dapat diserahkan.',
            AgreementStatus::Completed => 'Kesepakatan sudah selesai. Hasil pekerjaan tidak dapat diserahkan lagi.',
            AgreementStatus::Cancelled => 'Kesepakatan sudah dibatalkan. Hasil pekerjaan tidak dapat diserahkan.',
        };
    }

    /**
     * Mengembalikan alasan penolakan atau null bila versi baru boleh dikirim.
     *  - BR-31-04 (PBI-31): belum ada versi -> penyerahan pertama (Versi 1).
     *  - BR-33-xx (PBI-33): versi terakhir berstatus Perlu Revisi -> versi perbaikan (Versi n+1).
     *  - Versi terakhir Menunggu Tinjauan atau Disetujui -> ditolak.
     */
    public function submissionBlockReason(?Submission $latest): ?string
    {
        if ($latest === null) {
            return null;
        }

        return match ($latest->status) {
            SubmissionStatus::Submitted => "Hasil pekerjaan Versi {$latest->version_number} sedang ditinjau UMKM. Versi baru belum dapat dikirim.",
            SubmissionStatus::Approved => self::MSG_APPROVED,
            SubmissionStatus::RevisionRequested => null,
        };
    }

    /** BR-31-09: nomor versi berikutnya ditentukan server. */
    public function nextVersion(Agreement $agreement): int
    {
        return (int) Submission::query()->where('agreement_id', $agreement->getKey())->max('version_number') + 1;
    }

    public function latest(Agreement $agreement): ?Submission
    {
        return Submission::query()
            ->where('agreement_id', $agreement->getKey())
            ->orderByDesc('version_number')
            ->first();
    }

    // ------------------------------------------------------------------
    // Riwayat versi
    // ------------------------------------------------------------------

    /** Seluruh versi kesepakatan, terbaru di atas, beserta catatan revisi UMKM (BR-31-14). */
    public function history(Agreement $agreement): Collection
    {
        return Submission::query()
            ->where('agreement_id', $agreement->getKey())
            ->with(['revisionRequests' => fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id')])
            ->orderByDesc('version_number')
            ->get();
    }

    /** Jumlah permintaan revisi yang sudah dipakai pada kesepakatan (FR-15). */
    public function revisionsUsed(Agreement $agreement): int
    {
        return $agreement->revisionRequests()->count();
    }
}
