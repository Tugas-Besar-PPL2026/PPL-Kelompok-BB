<?php

namespace App\Services;

use App\Enums\AgreementStatus;
use App\Exceptions\ProgressUpdateNotAllowedException;
use App\Models\Agreement;
use App\Models\ProgressUpdate;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * [PBI-29 / FR-13] Logika bisnis pelaporan progres pekerjaan dan riwayat progres.
 *
 * Aturan yang dijalankan saat kandidat mengirim laporan (report), berurutan:
 *  1. Kesepakatan berstatus Aktif, dibaca ulang dengan penguncian baris.              BR-29-03, BR-29-09
 *  2. Persentase tidak boleh lebih kecil dari laporan terakhir, dibaca ulang juga.     BR-29-05, BR-29-09
 *  3. Baris progress_updates baru disimpan dengan waktu server.                       BR-29-07, BR-29-10
 *
 * Dipakai ulang oleh PBI-30 (UMKM memantau riwayat progres via page()/historyPaginated()/latest()).
 */
class ProgressUpdateService
{
    public const TIMEZONE = 'Asia/Jakarta';

    public const MSG_FAILED = 'Laporan progres gagal disimpan. Silakan coba lagi.';

    /** [PBI-30 / BR-30-07, BR-30-12] Riwayat Progres dipaginasi, terpisah dari paginator daftar kesepakatan. */
    public const HISTORY_PER_PAGE = 10;

    public const HISTORY_PAGE_NAME = 'progres_page';

    /** @throws ProgressUpdateNotAllowedException bila aturan bisnis tidak terpenuhi atau penyimpanan gagal */
    public function report(Agreement $agreement, int $percentage, string $note): ProgressUpdate
    {
        try {
            return DB::transaction(function () use ($agreement, $percentage, $note) {
                $locked = Agreement::query()->whereKey($agreement->getKey())->lockForUpdate()->firstOrFail();

                $this->ensureCanReport($locked, $percentage);

                return ProgressUpdate::create([
                    'agreement_id' => $locked->id,
                    'percentage' => $percentage,
                    'note' => $note,
                ]);
            });
        } catch (ProgressUpdateNotAllowedException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            throw new ProgressUpdateNotAllowedException(self::MSG_FAILED, 0, $e);
        }
    }

    /** @throws ProgressUpdateNotAllowedException */
    public function ensureCanReport(Agreement $agreement, int $percentage): void
    {
        $reason = $this->agreementBlockReason($agreement) ?? $this->percentageBlockReason($agreement, $percentage);

        if ($reason !== null) {
            throw new ProgressUpdateNotAllowedException($reason);
        }
    }

    /** BR-29-03: alasan kesepakatan tidak menerima laporan progres, atau null bila Aktif. */
    public function agreementBlockReason(Agreement $agreement): ?string
    {
        return match ($agreement->status) {
            AgreementStatus::Active => null,
            AgreementStatus::Draft, AgreementStatus::Sent => 'Kesepakatan belum aktif. Progres dapat dilaporkan setelah kesepakatan disetujui.',
            AgreementStatus::Rejected => 'Kesepakatan ditolak sehingga progres tidak dapat dilaporkan.',
            AgreementStatus::Completed => 'Kesepakatan sudah selesai. Progres tidak dapat dilaporkan lagi.',
            AgreementStatus::Cancelled => 'Kesepakatan sudah dibatalkan. Progres tidak dapat dilaporkan.',
        };
    }

    /** BR-29-05: persentase tidak boleh lebih kecil dari laporan terakhir (laporan pertama dibandingkan dengan 0). */
    public function percentageBlockReason(Agreement $agreement, int $percentage): ?string
    {
        $last = $this->latest($agreement)?->percentage ?? 0;

        return $percentage < $last
            ? "Persentase tidak boleh lebih kecil dari progres sebelumnya ({$last}%)."
            : null;
    }

    /** BR-29-10: progres terkini = laporan dengan id terbesar pada kesepakatan. */
    public function latest(Agreement $agreement): ?ProgressUpdate
    {
        return ProgressUpdate::query()
            ->where('agreement_id', $agreement->getKey())
            ->orderByDesc('id')
            ->first();
    }

    /** BR-29-11: seluruh laporan kesepakatan, terbaru di atas. */
    public function history(Agreement $agreement): Collection
    {
        return ProgressUpdate::query()
            ->where('agreement_id', $agreement->getKey())
            ->orderByDesc('id')
            ->get();
    }

    /** [PBI-30 / BR-30-07] Riwayat Progres dipaginasi (10/halaman), terbaru di atas. */
    public function historyPaginated(Agreement $agreement): LengthAwarePaginator
    {
        return ProgressUpdate::query()
            ->where('agreement_id', $agreement->getKey())
            ->orderByDesc('id')
            ->paginate(self::HISTORY_PER_PAGE, ['*'], self::HISTORY_PAGE_NAME);
    }

    /** Data lengkap halaman Kesepakatan & Progres untuk kandidat/UMKM pemilik kesepakatan. */
    public function page(Agreement $agreement): array
    {
        $agreement->loadMissing(['application.project.umkmProfile', 'application.candidateProfile']);

        $latest = $this->latest($agreement);
        $historyPaginator = $this->historyPaginated($agreement);
        $project = $agreement->application?->project;
        $deadline = $agreement->deadline;

        return [
            'agreement' => $agreement,
            'project' => $project,
            'code' => 'Kesepakatan #'.$agreement->id,
            'umkmName' => $project?->umkmProfile?->business_name ?? '-',
            'candidateName' => $agreement->application?->candidateProfile?->full_name ?? '-',
            'deadline' => $deadline ? $this->date($deadline) : null,
            'deadlinePassed' => $deadline !== null && $deadline->copy()->startOfDay()->lt(today()),
            'percentage' => $latest?->percentage ?? 0,
            'hasHistory' => $latest !== null,
            'lastReportedAt' => $latest?->created_at ? $this->dateTime($latest->created_at) : null,
            'blockReason' => $this->agreementBlockReason($agreement),
            'historyPaginator' => $historyPaginator,
            'history' => $historyPaginator->getCollection()->map(fn (ProgressUpdate $update) => $this->present($update))->all(),
        ];
    }

    /** Satu baris Riwayat Progres, siap ditampilkan (teks di-escape oleh Blade, BR-29-12). */
    public function present(ProgressUpdate $update): array
    {
        return [
            'percentage' => $update->percentage,
            'note' => $update->note,
            'reportedAt' => $update->created_at ? $this->dateTime($update->created_at) : null,
        ];
    }

    /** "25 Nov 2026, 21.05 WIB" (data disimpan UTC, ditampilkan WIB). */
    public function dateTime(CarbonInterface $value): string
    {
        return $value->copy()->timezone(self::TIMEZONE)->locale('id')->translatedFormat('j M Y, H.i').' WIB';
    }

    public function date(CarbonInterface $value): string
    {
        return $value->copy()->locale('id')->translatedFormat('j M Y');
    }
}
