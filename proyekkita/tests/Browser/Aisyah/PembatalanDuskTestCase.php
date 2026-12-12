<?php

namespace Tests\Browser\Aisyah;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Models\AgreementCancellation;
use App\Models\Notification;
use App\Models\User;
use Facebook\WebDriver\Exception\NoSuchAlertException;
use Illuminate\Support\Collection;
use Laravel\Dusk\Browser;
use Tests\Browser\Cerin\KesepakatanDuskTestCase;

/**
 * Dasar test Dusk PBI-27 (Mengajukan Pembatalan Kesepakatan) milik Aisyah. Juga dipakai PBI-28
 * lewat TanggapanPembatalanDuskTestCase.
 * File ini BUKAN Test Case (nama file tidak berakhiran Test.php).
 *
 * Mewarisi KesepakatanDuskTestCase milik Cerin, sehingga seluruh precondition dibuat LEWAT UI BROWSER:
 *   daftar UMKM -> Admin verifikasi -> buat proyek "Desain Menu Musiman Kedai" -> Admin setujui
 *   -> kandidat daftar & melamar -> UMKM terima -> susun & kirim kesepakatan -> kandidat setujui (Aktif).
 *
 * Database hanya DIBACA untuk verifikasi tambahan (jumlah pengajuan, notifikasi, status).
 * Pengecualian yang ditulis jelas di test terkait, karena tidak ada jalan lewat UI:
 *   - TC-PBI27-007/017 : status "Selesai" diatur langsung (aplikasi belum punya alur yang menghasilkan Selesai)
 *   - TC-PBI27-010     : pengajuan pihak lain disisipkan oleh proses PHP terpisah (simulasi request bersamaan)
 *   - TC-PBI27-018     : kegagalan database disimulasikan dengan trigger sementara pada tabel notifications
 */
abstract class PembatalanDuskTestCase extends KesepakatanDuskTestCase
{
    protected const LABEL_PROYEK = 'Desain Menu Musiman Kedai';

    protected const ALASAN_UMKM = 'Menu musiman ditunda karena kendala operasional dapur sehingga desain belum dibutuhkan.';

    protected const ALASAN_KANDIDAT = 'Saya harus mengikuti program magang penuh waktu sehingga tidak dapat melanjutkan proyek ini.';

    protected const CATATAN_TOLAK = 'Pekerjaan sudah berjalan, mohon dilanjutkan sesuai kesepakatan awal.';

    /* =========================================================================================
     |  Konfigurasi
     * ========================================================================================= */

    /** Kata sandi akun uji. Memakai DUSK_PASSWORD_UJI bila diisi di .env.dusk.local. */
    protected function kataSandiUji(): string
    {
        $nilai = env('DUSK_PASSWORD_UJI');

        return is_string($nilai) && trim($nilai) !== '' ? $nilai : 'PasswordUji123';
    }

    /** Screenshot bukti di tests/Browser/screenshots/. */
    protected function bukti(Browser $browser, string $nama): void
    {
        $browser->screenshot('Aisyah_'.$nama);
    }

    /* =========================================================================================
     |  Persiapan data lewat UI
     * ========================================================================================= */

    /**
     * UMKM terverifikasi + proyek "Desain Menu Musiman Kedai" + $jumlah kandidat dengan kesepakatan Aktif.
     *
     * @return array{umkm: array, proyek: array, daftar: list<array{kandidat: array, lamaran: int, kesepakatan: int}>, kandidat: array, kesepakatan: int}
     */
    protected function siapkanKesepakatanAktif(Browser $browser, int $jumlah = 1, ?array $nominalTermin = null): array
    {
        $umkm = $this->siapkanUmkmTerverifikasi($browser, 'UMKM');
        $proyek = $nominalTermin === null
            ? $this->siapkanProyekTerbit($browser, $umkm, self::LABEL_PROYEK, max($jumlah, 1), true)
            : $this->siapkanProyekTermin($browser, $umkm, self::LABEL_PROYEK, max($jumlah, 1), $nominalTermin);

        $daftar = [];
        for ($i = 1; $i <= $jumlah; $i++) {
            $daftar[] = $this->tambahKesepakatan($browser, $umkm, $proyek, "K{$i}", 'aktif');
        }

        return [
            'umkm' => $umkm,
            'proyek' => $proyek,
            'daftar' => $daftar,
            'kandidat' => $daftar[0]['kandidat'],
            'kesepakatan' => $daftar[0]['kesepakatan'],
        ];
    }

    /**
     * Seperti buatProyek() milik Cerin, tetapi dengan skema pembayaran Bertahap sesuai $nominal
     * (mis. [1000000, 1500000] atau 3 termin), lalu Admin menyetujuinya. Semua lewat UI.
     *
     * @param  list<int>  $nominal  nominal tiap termin; total kompensasi = jumlahnya
     * @return array{id: int, judul: string, kuota: int, keterampilan: string}
     */
    protected function siapkanProyekTermin(Browser $browser, array $umkm, string $label, int $kuota, array $nominal): array
    {
        $proyek = $this->persiapan("buat proyek {$label} dengan ".count($nominal).' termin', function () use ($browser, $umkm, $label, $kuota, $nominal) {
            $judul = "{$this->kodeTc} {$label} {$this->stempel}";

            $this->masuk($browser, $umkm);
            $browser->clickLink('Proyek Saya')
                ->waitFor('@buat-proyek', 20)
                ->click('@buat-proyek')
                ->waitForLocation('/umkm/proyek/buat', 20);

            $kategori = $browser->script("return [...document.querySelectorAll('#category_id option')].map(o => o.value).filter(v => v !== '')[0] || null;")[0];
            $this->assertNotNull($kategori, 'Tidak ada kategori aktif pada data master.');
            $keterampilan = $browser->script("const l = document.querySelector('label.pick[dusk^=\"skill-\"]'); return l ? {dusk: l.getAttribute('dusk'), nama: l.innerText.trim()} : null;")[0];
            $this->assertNotNull($keterampilan, 'Tidak ada keterampilan aktif pada data master.');

            $browser->type('title', $judul)
                ->select('category_id', (string) $kategori)
                ->click('@'.$keterampilan['dusk'])
                ->type('description', "Proyek uji otomatis {$this->kodeTc} untuk pengujian pembatalan kesepakatan.")
                ->type('expected_output', "Hasil pekerjaan uji {$this->kodeTc}");

            $browser->script([
                "document.getElementById('application_deadline').value = '".now()->addDays(30)->toDateString()."';",
                "document.getElementById('target_completion_date').value = '".now()->addDays(60)->toDateString()."';",
            ]);
            $browser->clear('quota')->type('quota', (string) $kuota);

            $browser->type('total_compensation', (string) array_sum($nominal))
                ->click('@cara-bertahap')
                ->waitUntil("document.querySelectorAll('#tabel-termin tbody tr').length >= 2", 10);
            for ($baris = 3; $baris <= count($nominal); $baris++) {
                $browser->click('@tambah-termin')
                    ->waitUntil("document.querySelectorAll('#tabel-termin tbody tr').length >= {$baris}", 10);
            }
            foreach (array_values($nominal) as $i => $jumlah) {
                $baris = $i + 1;
                $browser->type("#tabel-termin tbody tr:nth-child({$baris}) [name$=\"[condition]\"]", "Pembayaran termin {$baris} sesuai kemajuan pekerjaan")
                    ->type("#tabel-termin tbody tr:nth-child({$baris}) .term-amount", (string) $jumlah);
            }

            $browser->script('window.scrollTo(0, 0);');
            $browser->click('@tinjau-ajukan')
                ->waitForText('Syarat Pengajuan', 20)
                ->check('@pernyataan')
                ->click('@ajukan-moderasi')
                ->waitForText('Proyek diajukan dan menunggu moderasi admin.', 20);

            preg_match('#/umkm/proyek/(\d+)/tinjau#', (string) $browser->driver->getCurrentURL(), $m);
            $this->assertNotEmpty($m[1] ?? null, 'ID proyek tidak ditemukan pada URL halaman tinjau.');
            $this->keluar($browser);

            return ['id' => (int) $m[1], 'judul' => $judul, 'kuota' => $kuota, 'keterampilan' => $keterampilan['nama']];
        });

        $this->setujuiProyek($browser, $proyek);

        return $proyek;
    }

    /** Pihak $akun mengajukan pembatalan lewat dialog di detail kesepakatan. Diakhiri logout. */
    protected function ajukanSebagai(Browser $browser, array $akun, int $kesepakatanId, string $alasan): void
    {
        $this->persiapan("{$akun['nama']} mengajukan pembatalan kesepakatan {$kesepakatanId}", function () use ($browser, $akun, $kesepakatanId, $alasan) {
            $this->masuk($browser, $akun);
            $this->bukaDetailLewatMenu($browser, $akun['peran'], $kesepakatanId);
            $this->bukaDialogPembatalan($browser);
            $this->isiAlasan($browser, $alasan);
            $this->kirimPengajuan($browser);
            $browser->assertSee('Pengajuan pembatalan berhasil dikirim');
            $this->keluar($browser);
        });
    }

    /** [PBI-28] Pihak lain menanggapi pengajuan: $pilihan setujui | tolak. Diakhiri logout. */
    protected function tanggapiSebagai(Browser $browser, array $akun, int $kesepakatanId, string $pilihan, string $catatan = ''): void
    {
        $this->persiapan("{$akun['nama']} {$pilihan} pembatalan kesepakatan {$kesepakatanId}", function () use ($browser, $akun, $kesepakatanId, $pilihan, $catatan) {
            $this->masuk($browser, $akun);
            $this->bukaDetailLewatMenu($browser, $akun['peran'], $kesepakatanId);
            $browser->click('@tanggapi-pembatalan')
                ->waitFor('@form-tanggapan-pembatalan', 20)
                ->click("@opsi-{$pilihan}-pembatalan");
            if ($catatan !== '') {
                $browser->type('@input-catatan-tanggapan', $catatan);
            }
            $browser->waitForReload(fn (Browser $b) => $b->click('@kirim-tanggapan-pembatalan'), 30)
                ->assertSee($pilihan === 'tolak' ? 'Pembatalan ditolak.' : 'Pembatalan disetujui.');
            $this->keluar($browser);
        });
    }

    /* =========================================================================================
     |  Langkah skenario
     * ========================================================================================= */

    /** Menu samping "Kesepakatan & Progres" -> tombol Buka (UMKM) / kartu (kandidat) -> detail kesepakatan. */
    protected function bukaDetailLewatMenu(Browser $browser, string $peran, int $kesepakatanId): Browser
    {
        $browser->clickLink('Kesepakatan & Progres')
            ->waitForLocation("/{$peran}/kesepakatan", 20)
            ->waitFor('@tab-kesepakatan', 20)
            ->click($peran === 'umkm' ? "@buka-kesepakatan-{$kesepakatanId}" : "@kartu-kesepakatan-{$kesepakatanId}");

        return $browser->waitForLocation("/{$peran}/kesepakatan/{$kesepakatanId}", 20)
            ->waitFor('@bagian-pembatalan', 20);
    }

    /** Buka langsung URL detail (dipakai untuk mengulang/memuat ulang detail yang sama). */
    protected function bukaDetailLewatUrl(Browser $browser, string $peran, int $kesepakatanId): Browser
    {
        return $browser->visit("/{$peran}/kesepakatan/{$kesepakatanId}")->waitFor('@bagian-pembatalan', 20);
    }

    protected function bukaDialogPembatalan(Browser $browser): Browser
    {
        return $browser->click('@ajukan-pembatalan')
            ->waitFor('#dialog-pembatalan.show', 10)
            ->assertVisible('@input-alasan-pembatalan');
    }

    /**
     * Isi kolom alasan. $lewatScript dipakai untuk teks sangat panjang (lebih dari maxlength 1000) yang
     * "ditempel", karena atribut maxlength memotong ketikan biasa.
     */
    protected function isiAlasan(Browser $browser, string $alasan, bool $lewatScript = false): Browser
    {
        $browser->clear('@input-alasan-pembatalan');

        if ($lewatScript) {
            $browser->script(sprintf(
                "document.querySelector('[dusk=\"input-alasan-pembatalan\"]').value = %s;",
                json_encode($alasan)
            ));
        } elseif ($alasan !== '') {
            $browser->type('@input-alasan-pembatalan', $alasan);
        }

        return $browser;
    }

    /** Klik "Kirim Pengajuan" dan tunggu halaman dimuat ulang. */
    protected function kirimPengajuan(Browser $browser, int $detik = 30): Browser
    {
        return $browser->waitForReload(fn (Browser $b) => $b->click('@kirim-pembatalan'), $detik);
    }

    /**
     * Uji HTTP lewat browser: kirim POST memakai sesi login dan token CSRF halaman yang sedang terbuka
     * (meta csrf-token atau input _token), sama seperti alat HTTP dengan cookie sesi yang valid.
     */
    protected function kirimPostLewatBrowser(Browser $browser, string $url, array $isian): Browser
    {
        $skrip = <<<'JS'
            const token = document.querySelector('meta[name="csrf-token"]')?.content
                || document.querySelector('input[name="_token"]')?.value || '';
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = %s;
            for (const [nama, nilai] of Object.entries(Object.assign({_token: token}, %s))) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = nama;
                input.value = nilai;
                form.appendChild(input);
            }
            document.body.appendChild(form);
            form.submit();
            JS;

        return $browser->waitForReload(
            fn (Browser $b) => $b->script(sprintf($skrip, json_encode($url), json_encode((object) $isian))),
            30
        );
    }

    /** Pastikan tidak ada dialog alert/confirm JavaScript yang terbuka. */
    protected function assertTidakAdaDialogAlert(Browser $browser): void
    {
        try {
            $teks = $browser->driver->switchTo()->alert()->getText();
            $browser->driver->switchTo()->alert()->dismiss();
            $this->fail("Muncul dialog alert: {$teks}");
        } catch (NoSuchAlertException) {
            $this->addToAssertionCount(1);
        }
    }

    /* =========================================================================================
     |  Verifikasi database (hanya membaca)
     * ========================================================================================= */

    protected function idPengguna(array $akun): int
    {
        return (int) User::query()->where('email', $akun['email'])->value('id');
    }

    /** @return Collection<int, AgreementCancellation> pengajuan pembatalan sebuah kesepakatan, urut id */
    protected function pengajuan(int $kesepakatanId): Collection
    {
        return AgreementCancellation::query()->where('agreement_id', $kesepakatanId)->orderBy('id')->get();
    }

    /** Jumlah notifikasi "pengajuan pembatalan" untuk sebuah kesepakatan (opsional: milik pengguna tertentu). */
    protected function jumlahNotifikasiPengajuan(int $kesepakatanId, ?int $userId = null): int
    {
        return Notification::query()
            ->where('type', 'cancellation_requested')
            ->where('related_type', 'agreement')
            ->where('related_id', $kesepakatanId)
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->count();
    }

    protected function statusKesepakatan(int $kesepakatanId): string
    {
        $status = Agreement::query()->whereKey($kesepakatanId)->value('status');

        return $status instanceof AgreementStatus ? $status->value : (string) $status;
    }

    /**
     * PENGECUALIAN (bukan lewat UI): mengubah status kesepakatan langsung di database testing.
     * Hanya dipakai bila aplikasi tidak menyediakan alur UI untuk status tersebut (mis. "Selesai"),
     * atau test case memang meminta "penguji lain mengubah status di database testing" (TC-PBI27-017).
     */
    protected function ubahStatusLangsung(int $kesepakatanId, AgreementStatus $status): void
    {
        Agreement::query()->whereKey($kesepakatanId)->update(['status' => $status->value]);
    }
}
