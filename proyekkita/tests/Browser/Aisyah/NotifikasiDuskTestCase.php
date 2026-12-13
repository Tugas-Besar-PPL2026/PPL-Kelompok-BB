<?php

namespace Tests\Browser\Aisyah;

use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;

/**
 * Dasar test Dusk PBI-41 (Melihat dan Mengelola Notifikasi Aktivitas) milik Aisyah.
 * File ini BUKAN Test Case (nama file tidak berakhiran Test.php).
 *
 * Akun dibuat LEWAT UI BROWSER (daftar, verifikasi, proyek, lamaran, kesepakatan) memakai helper Cerin/PBI-27.
 * Notifikasi dibuat dengan dua cara, sesuai precondition test case "(dibuat oleh aktivitas PBI lain atau data uji)":
 *   - aktivitas sungguhan lewat UI: verifikasi UMKM, proyek menunggu moderasi, lamaran baru, pengajuan pembatalan;
 *   - data uji: buatNotifikasiUji() menyisipkan notifikasi milik akun uji ke database testing. Dipakai bila jumlah
 *     atau keadaannya tidak praktis dibuat lewat UI (25 notifikasi, 10 belum dibaca, data terkait yang sudah hilang).
 */
abstract class NotifikasiDuskTestCase extends PembatalanDuskTestCase
{
    /* =========================================================================================
     |  Data uji
     * ========================================================================================= */

    /**
     * Menyisipkan $jumlah notifikasi untuk $userId dengan waktu berbeda (nomor 1 paling lama, nomor $jumlah terbaru).
     * $belumDibaca notifikasi TERBARU ditandai belum dibaca, sisanya sudah dibaca.
     *
     * $opsi: type, related_type, related_id, pesan (callable fn(int $nomor): string)
     *
     * @return array<int, int> nomor => id notifikasi
     */
    protected function buatNotifikasiUji(int $userId, int $jumlah, int $belumDibaca, array $opsi = []): array
    {
        $pesan = $opsi['pesan'] ?? fn (int $nomor) => "Notifikasi uji {$this->kodeTc} nomor {$nomor} ({$this->stempel}).";
        $ids = [];

        for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
            $ids[$nomor] = (int) DB::table('notifications')->insertGetId([
                'user_id' => $userId,
                'type' => $opsi['type'] ?? 'lamaran_status',
                'message' => mb_substr($pesan($nomor), 0, 255),
                'related_type' => $opsi['related_type'] ?? null,
                'related_id' => $opsi['related_id'] ?? null,
                'is_read' => $nomor <= $jumlah - $belumDibaca,
                'created_at' => now()->subMinutes($jumlah - $nomor),
            ]);
        }

        return $ids;
    }

    /* =========================================================================================
     |  Langkah skenario
     * ========================================================================================= */

    /** Klik lonceng di navbar -> halaman Notifikasi. */
    protected function bukaLewatLonceng(Browser $browser): Browser
    {
        return $browser->click('@lonceng-notifikasi')
            ->waitForLocation('/notifikasi', 20)
            ->waitFor('@tab-notifikasi', 20);
    }

    /** Angka pada badge lonceng; 0 bila badge tidak tampil. */
    protected function angkaBadge(Browser $browser): int
    {
        $teks = $browser->script("const b = document.querySelector('[dusk=\"badge-lonceng\"]'); return b ? b.innerText.trim() : '';")[0];

        return $teks === '' ? 0 : (int) $teks;
    }

    /** @return list<string> pesan notifikasi yang tampil, urut dari atas */
    protected function pesanTampil(Browser $browser): array
    {
        return $browser->script("return [...document.querySelectorAll('[dusk=\"pesan-notifikasi\"]')].map(e => e.innerText.trim());")[0];
    }

    /** @return list<string> label jenis yang tampil, urut dari atas */
    protected function jenisTampil(Browser $browser): array
    {
        return $browser->script("return [...document.querySelectorAll('[dusk=\"jenis-notifikasi\"]')].map(e => e.innerText.trim());")[0];
    }

    /** Status baca item notifikasi di halaman: 'dibaca' | 'belum-dibaca'. */
    protected function statusTampil(Browser $browser, int $notifikasiId): string
    {
        return (string) $browser->attribute("@notifikasi-{$notifikasiId}", 'data-status');
    }

    /* =========================================================================================
     |  Verifikasi database (hanya membaca)
     * ========================================================================================= */

    protected function jumlahBelumDibaca(int $userId): int
    {
        return Notification::query()->where('user_id', $userId)->where('is_read', false)->count();
    }

    protected function sudahDibaca(int $notifikasiId): bool
    {
        return (bool) Notification::query()->whereKey($notifikasiId)->value('is_read');
    }

    /** @return list<string> semua pesan notifikasi milik pengguna */
    protected function pesanMilik(int $userId): array
    {
        return Notification::query()->where('user_id', $userId)->pluck('message')->all();
    }

    /** ID notifikasi terbaru milik pengguna dengan $type (dan, bila diisi, pesan persis $pesan). */
    protected function idNotifikasi(int $userId, string $type, ?string $pesan = null): int
    {
        $id = (int) Notification::query()
            ->where('user_id', $userId)
            ->where('type', $type)
            ->when($pesan !== null, fn ($q) => $q->where('message', $pesan))
            ->latest('id')
            ->value('id');
        $this->assertGreaterThan(0, $id, "Notifikasi {$type} tidak ditemukan.");

        return $id;
    }
}
