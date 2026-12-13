<?php

namespace Tests\Browser\Aisyah\PBI41;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\Browser\Aisyah\NotifikasiDuskTestCase;

/**
 * TC-PBI41-012 (Negatif) - Notifikasi tidak tersimpan bila aksi asal gagal; pesan dipotong 255 karakter.
 *
 * Uji otomatis tanpa browser (test case: "Tidak dapat diuji lewat Dusk"), tetap di folder PBI-41 dan memakai
 * database dusk. Penerima notifikasi adalah akun Admin uji. Notifikasi yang dibuat test ini dihapus lagi di akhir
 * agar tidak mengotori halaman Notifikasi Admin.
 *
 * Expected : Tidak ada notifikasi tersimpan dari transaksi yang gagal. Notifikasi pesan panjang (300 karakter)
 *            tersimpan dengan message 255 karakter.
 */
#[Group('pbi41')]
#[Group('TC-PBI41-012')]
class TC_PBI41_012_Test extends NotifikasiDuskTestCase
{
    public function test_TC_PBI41_012_transaksi_gagal_dan_pesan_dipotong(): void
    {
        $service = app(NotificationService::class);
        $adminId = $this->idPengguna($this->akunAdmin());
        $this->assertGreaterThan(0, $adminId, 'Akun Admin uji tidak ditemukan.');
        $penanda = "TC-PBI41-012 {$this->stempel}";
        $dibuat = [];

        try {
            // Langkah 1: send() di dalam transaksi, lalu transaksi digagalkan.
            try {
                DB::transaction(function () use ($service, $adminId, $penanda) {
                    $service->send($adminId, 'uji_transaksi', "{$penanda} transaksi gagal");
                    throw new RuntimeException('Simulasi aksi asal gagal');
                });
                $this->fail('Transaksi seharusnya gagal.');
            } catch (RuntimeException $e) {
                $this->assertSame('Simulasi aksi asal gagal', $e->getMessage());
            }

            // Langkah 2: send() dengan pesan 300 karakter.
            $panjang = $penanda.' '.str_repeat('x', 300 - mb_strlen($penanda) - 1);
            $this->assertSame(300, mb_strlen($panjang));
            $dibuat[] = $service->send($adminId, 'uji_pesan_panjang', $panjang)->id;

            // Langkah 3: periksa tabel notifications.
            $this->assertFalse(
                Notification::query()->where('user_id', $adminId)->where('message', "{$penanda} transaksi gagal")->exists(),
                'Tidak ada notifikasi tersimpan dari transaksi yang gagal.'
            );
            $tersimpan = Notification::query()->findOrFail($dibuat[0]);
            $this->assertSame(255, mb_strlen($tersimpan->message), 'Pesan dipotong menjadi 255 karakter.');
            $this->assertSame(mb_substr($panjang, 0, 255), $tersimpan->message);
            $this->assertFalse((bool) $tersimpan->is_read, 'Notifikasi baru berstatus belum dibaca.');
        } finally {
            Notification::query()->whereIn('id', $dibuat)->delete();
        }
    }
}
