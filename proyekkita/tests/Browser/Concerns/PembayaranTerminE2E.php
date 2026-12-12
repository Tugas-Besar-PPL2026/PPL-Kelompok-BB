<?php

namespace Tests\Browser\Concerns;

use Illuminate\Support\Carbon;
use Laravel\Dusk\Browser;

trait PembayaranTerminE2E
{
    use AlurE2EProyekKita;

    protected function jedaLangkah(): void
    {
        $jeda = (int) env('DUSK_JEDA', 500);
        if ($jeda > 0) {
            usleep($jeda * 1000);
        }
    }

    protected function keluar(Browser $browser): Browser
    {
        // Hapus sesi langsung: logout bukan bagian dari skenario yang diuji
        $browser->driver->manage()->deleteAllCookies();
        $browser->visit('/login')->waitFor('@masuk');

        $this->jedaLangkah();

        return $browser;
    }

    protected function keluarDariSesi(Browser $browser): void
    {
        $this->keluar($browser);
    }

    /**
     * Menyiapkan proyek terbit -> kandidat mendaftar & melamar -> UMKM menerima pelamar ->
     * UMKM menyusun & mengirim kesepakatan -> kandidat menyetujui kesepakatan.
     * Mengembalikan ['agreement_id' => int, 'project_id' => int, 'judul' => string, 'kandidat' => array].
     */
    protected function siapkanKesepakatanAktifLewatUi(Browser $browser, string $label = 'Termin'): array
    {
        $proyek = $this->terbitkanSatuProyek($browser, $label);
        $kandidat = $this->siapkanKandidat($browser, $label, 'lengkap');

        // 1. Kandidat mengajukan lamaran
        $this->masukSebagaiKandidat($browser, $kandidat);
        $this->ajukanLamaran($browser, $proyek['judul']);
        $this->keluarDariSesi($browser);

        // 2. UMKM menerima kandidat & menyusun/mengirim kesepakatan
        $this->masukSebagaiUmkm($browser);
        $this->putuskanPelamar($browser, $proyek['id'], $kandidat['nama'], 'accept');

        $currentPath = (string) parse_url($browser->driver->getCurrentURL(), PHP_URL_PATH);
        if (! str_contains($currentPath, '/umkm/seleksi/pelamar/')) {
            $this->bukaSeleksiProyek($browser, $proyek['id']);
            $browser->click('a[aria-label="Lihat detail pelamar '.$kandidat['nama'].'"]')
                ->waitFor('@panel-keputusan');
        }

        $browser->driver->executeScript(<<<'JS'
            const path = window.location.pathname;
            const match = path.match(/\/umkm\/seleksi\/pelamar\/(\d+)/);
            const tokenMeta = document.querySelector('meta[name="csrf-token"]');
            const csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';
            if (match) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `/umkm/seleksi/pelamar/${match[1]}/kesepakatan`;
                if (csrf) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = '_token';
                    input.value = csrf;
                    form.appendChild(input);
                }
                document.body.appendChild(form);
                form.submit();
            }
        JS);

        $browser->waitUntil("window.location.pathname.includes('/umkm/kesepakatan/') && window.location.pathname.endsWith('/susun')");

        $agreementId = $this->idDariUrl($browser, '#/umkm/kesepakatan/(\d+)/susun#');

        $deadline = Carbon::today()->addDays(21)->format('Y-m-d');

        $browser->waitFor('@form-kesepakatan')
            ->type('@ruang-lingkup', 'Pengerjaan proyek sesuai kebutuhan termin pembayaran yang disepakati.')
            ->type('@hasil-diserahkan', "Hasil pekerjaan tahap awal\nHasil akhir proyek");

        $browser->driver->executeScript(
            "const el = document.querySelector('[dusk=\"tenggat\"]') || document.getElementById('deadline');"
            ."if (el) { el.value = arguments[0]; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); }",
            [$deadline]
        );

        $browser->type('@batas-revisi', '2');

        $browser->script(
            "const form = document.getElementById('form-kesepakatan');"
            ."if (form) {"
            ."let aksiInput = form.querySelector('input[name=\"aksi\"]');"
            ."if (!aksiInput) { aksiInput = document.createElement('input'); aksiInput.type = 'hidden'; aksiInput.name = 'aksi'; form.appendChild(aksiInput); }"
            ."aksiInput.value = 'kirim';"
            ."if (typeof form.requestSubmit === 'function') { form.requestSubmit(); } else { form.submit(); }"
            ."}"
        );

        $browser->waitUntil("new RegExp('^/umkm/kesepakatan/{$agreementId}$').test(window.location.pathname)")
            ->waitForText('Kesepakatan');

        $this->jedaLangkah();
        $this->keluarDariSesi($browser);

        // 3. Kandidat menyetujui kesepakatan agar kesepakatan aktif
        $this->masukSebagaiKandidat($browser, $kandidat);
        $browser->visit("/kandidat/kesepakatan/{$agreementId}/tanggapi")
            ->waitFor('@form-tanggapan')
            ->click('@opsi-setujui')
            ->check('@pemahaman')
            ->press('@kirim-tanggapan')
            ->waitUntil("window.location.pathname.indexOf('/tanggapi') === -1");

        $this->jedaLangkah();
        $this->keluarDariSesi($browser);

        return [
            'agreement_id' => $agreementId,
            'project_id' => $proyek['id'],
            'judul' => $proyek['judul'],
            'kandidat' => $kandidat,
        ];
    }

    protected function bukaHalamanPembayaranTermin(Browser $browser, int $agreementId): Browser
    {
        $browser->visit("/umkm/kesepakatan/{$agreementId}/pembayaran")
            ->assertPathIs("/umkm/kesepakatan/{$agreementId}/pembayaran")
            ->waitForText('Pencatatan Pembayaran Termin')
            ->assertSee('Daftar Termin')
            ->assertSee('Status Pembayaran')
            ->assertSee('Catat Pembayaran Termin');

        $this->jedaLangkah();

        return $browser;
    }

    protected function ambilNilaiTerminPertama(Browser $browser): string
    {
        return (string) ($browser->driver->executeScript(
            "const opt = document.querySelector('#payment_term_id option[value]:not([value=\"\"])'); return opt ? opt.value : '';"
        ) ?? '');
    }

    protected function isiFormPembayaranTermin(
        Browser $browser,
        ?string $termValue = null,
        ?string $paidAt = null,
        ?string $referenceNumber = null,
        ?string $proofFilePath = null
    ): Browser {
        if ($termValue !== null) {
            $browser->select('payment_term_id', $termValue);
            $this->jedaLangkah();
        }

        if ($paidAt !== null) {
            $browser->driver->executeScript(
                "const el = document.getElementById('paid_at'); if (el) { el.value = arguments[0]; el.dispatchEvent(new Event('change', { bubbles: true })); }",
                [$paidAt]
            );
            $this->jedaLangkah();
        }

        if ($referenceNumber !== null) {
            $browser->type('reference_number', $referenceNumber);
            $this->jedaLangkah();
        }

        if ($proofFilePath !== null) {
            $browser->attach('proof_file', $proofFilePath);
            $this->jedaLangkah();
        }

        return $browser;
    }

    protected function submitFormPembayaranTermin(Browser $browser): Browser
    {
        $browser->press('Simpan Pembayaran Termin');
        $this->jedaLangkah();

        return $browser;
    }

    protected function lepaskanValidasiBawaanFormPembayaran(Browser $browser): Browser
    {
        $browser->script(
            "const form = document.querySelector('form[action*=\"/pembayaran\"]');"
            ."if (form) { form.setAttribute('novalidate', 'novalidate'); }"
            ."document.querySelectorAll('form[action*=\"/pembayaran\"] [required], form[action*=\"/pembayaran\"] [accept]').forEach(el => {"
            ."el.removeAttribute('required'); el.removeAttribute('accept');"
            ."});"
        );

        $this->jedaLangkah();

        return $browser;
    }

    protected function buatBerkasDummy(string $namaFile, int $ukuranKb = 50, string $kontenHeader = ''): string
    {
        $dir = storage_path('framework/testing/dusk-pbi34');
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $path = $dir.DIRECTORY_SEPARATOR.$namaFile;
        $fp = fopen($path, 'w+b');

        if ($kontenHeader !== '') {
            fwrite($fp, $kontenHeader);
        }

        $targetBytes = max(1, $ukuranKb * 1024);
        $currentSize = ftell($fp);
        if ($currentSize < $targetBytes) {
            fseek($fp, $targetBytes - 1);
            fwrite($fp, "\0");
        }

        fclose($fp);

        return $path;
    }

    protected function tanggalHariIniIso(): string
    {
        return Carbon::today()->format('Y-m-d');
    }
}