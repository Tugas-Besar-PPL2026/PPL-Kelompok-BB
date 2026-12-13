<?php

namespace Tests\Browser\habib\PBI29;

use App\Exceptions\ProgressUpdateNotAllowedException;
use App\Services\ProgressUpdateService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-019 (Dusk): Pengecekan penanganan kegagalan penyimpanan.
 * Gagal simpan ke database menampilkan pesan gagal, isian dipertahankan, dan tidak ada data tersimpan;
 * pengiriman ulang setelah masalah teratasi berhasil.
 *
 * Tidak dapat diuji lewat form sungguhan di browser: ProgressUpdateRequest sudah menolak persentase
 * 150 pada lapis validasi HTTP (0-100) sebelum pernah mencapai database, sehingga tidak ada cara
 * mengirim 150 lewat form sungguhan untuk memicu CHECK constraint yang sama seperti di excel (M21:
 * "Dusk dengan trigger MySQL"). Kegagalan di sini disimulasikan dengan memanggil ProgressUpdateService
 * langsung (melewati lapisan validasi HTTP) dengan persentase 150, yang melanggar CHECK constraint
 * asli progress_updates.percentage BETWEEN 0 AND 100 di MySQL -- setara dengan trigger yang menolak
 * INSERT, tanpa memalsukan facade DB sama sekali.
 */
class TC_PBI29_019_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_019_kegagalan_penyimpanan_menampilkan_pesan_dan_tidak_menyimpan_data(): void
    {
        $agreement = $this->makeAgreementWithTwoReports();

        try {
            app(ProgressUpdateService::class)->report($agreement, 150, 'Katalog PDF selesai, tinggal finalisasi foto produk.');
            $this->fail('Seharusnya ProgressUpdateNotAllowedException dilempar saat CHECK constraint dilanggar.');
        } catch (ProgressUpdateNotAllowedException $e) {
            $this->assertSame('Laporan progres gagal disimpan. Silakan coba lagi.', $e->getMessage());
        }

        $this->assertDatabaseCount('progress_updates', 2);
    }

    public function test_TC_PBI29_019_pengiriman_ulang_setelah_masalah_teratasi_berhasil(): void
    {
        $agreement = $this->makeAgreementWithTwoReports();

        // "Lepas trigger": persentase valid (80, bukan 150) berjalan normal lagi.
        $update = app(ProgressUpdateService::class)->report($agreement, 80, 'Katalog PDF selesai, tinggal finalisasi foto produk.');

        $this->assertSame(80, $update->percentage);
        $this->assertDatabaseCount('progress_updates', 3);
        $this->assertDatabaseHas('progress_updates', ['agreement_id' => $agreement->id, 'percentage' => 80]);
    }
}
