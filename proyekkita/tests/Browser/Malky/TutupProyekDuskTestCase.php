<?php

namespace Tests\Browser\Malky;

use App\Enums\ApplicationStatus;
use App\Models\Project;
use Laravel\Dusk\Browser;

/**
 * Base class Dusk PBI-23 (Menutup Proyek). File ini BUKAN test case.
 * Test case ada di folder PBI23, satu file untuk setiap TC-PBI23-001 sampai TC-PBI23-010.
 * Data precondition memakai helper PBI-22: UMKM Rina Kartika (Kopi Nusantara), proyek Dipublikasikan
 * 'Redesain Katalog Digital & Label Kemasan Kopi Nusantara', dan pelamar Dimas, Salsa, Fajar, Wulan.
 * Langkah dilakukan seperti pengguna: masuk lewat halaman Masuk, berpindah halaman lewat menu dan tombol.
 */
abstract class TutupProyekDuskTestCase extends UbahProyekDuskTestCase
{
    protected const PESAN_SUDAH_DITUTUP = 'Proyek ini sudah ditutup atau belum dipublikasikan.';

    protected const PESAN_DETAIL_DITUTUP = 'Proyek ini sudah ditutup dan tidak lagi menerima lamaran.';

    protected const ALASAN = [
        'Kuota kandidat sudah terpenuhi',
        'Kebutuhan proyek sudah terpenuhi',
        'Proyek dibatalkan oleh UMKM',
        'Tidak ada pelamar yang sesuai',
    ];

    /** Pelamar TC-PBI23-002: Fajar dan Salsa Diterima, Dimas Menunggu Keputusan, Wulan Ditolak. */
    protected function pelamarKuotaPenuh(): array
    {
        return [
            'Fajar Ramadhan' => ['fajar@kandidat.test', ApplicationStatus::Accepted],
            'Salsa Nabila' => ['salsa@kandidat.test', ApplicationStatus::Accepted],
            'Dimas Pratama' => ['dimas@kandidat.test', ApplicationStatus::Pending],
            'Wulan Sari' => ['wulan@kandidat.test', ApplicationStatus::Rejected],
        ];
    }

    /** Klik menu Proyek Saya lalu tombol Tutup Proyek pada kartu, tunggu modal terbuka. */
    protected function bukaModalTutup(Browser $browser, Project $project): Browser
    {
        return $this->bukaProyekSaya($browser)
            ->click('@tutup-proyek-' . $project->id)
            ->waitFor('@modal-tutup-' . $project->id)
            ->assertSeeIn('@modal-tutup-' . $project->id, 'Tutup Proyek?');
    }

    /** Pilih alasan penutupan di modal. */
    protected function pilihAlasan(Browser $browser, Project $project, string $alasan): Browser
    {
        return $browser->select('@alasan-tutup-' . $project->id, $alasan)
            ->waitUntilEnabled('@konfirmasi-tutup-' . $project->id);
    }

    /** Klik Tutup Proyek di modal lalu tunggu kembali ke Proyek Saya. */
    protected function konfirmasiTutup(Browser $browser, Project $project): Browser
    {
        return $browser->clickAndWaitForReload('@konfirmasi-tutup-' . $project->id)
            ->assertPathIs('/umkm/proyek');
    }

    /** Buka modal, pilih alasan, lalu tutup proyek. */
    protected function tutupProyek(Browser $browser, Project $project, string $alasan): Browser
    {
        $this->bukaModalTutup($browser, $project);
        $this->pilihAlasan($browser, $project, $alasan);

        return $this->konfirmasiTutup($browser, $project);
    }

    /** Isi notifikasi penutupan yang diterima pelamar. */
    protected function pesanNotifikasi(string $alasan): string
    {
        return 'Proyek ' . self::JUDUL . " sudah ditutup oleh Kopi Nusantara dan tidak menerima lamaran baru. Alasan: {$alasan}.";
    }
}
