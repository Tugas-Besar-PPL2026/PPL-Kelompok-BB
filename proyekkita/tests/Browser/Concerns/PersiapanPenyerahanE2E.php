<?php

namespace Tests\Browser\Concerns;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;

/** PBI-31–33. Data skenario melalui antarmuka, database hanya untuk verifikasi. */
trait PersiapanPenyerahanE2E
{
    protected const MSG_SUKSES_V1 = 'Hasil pekerjaan Versi 1 berhasil diserahkan dan berstatus Menunggu Tinjauan.';

    protected const MSG_SEDANG_DITINJAU = 'Versi 1 sedang ditinjau UMKM.';

    protected const MSG_TOLAK_DITINJAU = 'Hasil pekerjaan Versi 1 sedang ditinjau UMKM. Versi baru belum dapat dikirim.';

    protected const MSG_DISETUJUI = 'Hasil pekerjaan sudah disetujui UMKM.';

    protected const MSG_TOLAK_DISETUJUI = 'Hasil pekerjaan sudah disetujui UMKM. Penyerahan baru tidak diperlukan.';

    protected const MSG_ISI_MINIMAL = 'Isi minimal salah satu: berkas hasil pekerjaan atau tautan hasil pekerjaan.';

    protected const MSG_DESKRIPSI_WAJIB = 'Deskripsi hasil pekerjaan wajib diisi.';

    protected const MSG_DESKRIPSI_MAKS = 'Deskripsi hasil pekerjaan maksimal 2000 karakter.';

    protected const MSG_FORMAT = 'Berkas hasil pekerjaan harus berformat PDF, JPG, PNG, atau ZIP.';

    protected const MSG_UKURAN = 'Ukuran berkas hasil pekerjaan maksimal 25 MB.';

    protected const MSG_KOSONG = 'Berkas hasil pekerjaan kosong dan tidak dapat diunggah.';

    protected const MSG_GAGAL_UNGGAH = 'Berkas hasil pekerjaan gagal diunggah. Silakan coba lagi.';

    protected const MSG_TAUTAN_TIDAK_VALID = 'Tautan hasil pekerjaan harus berupa URL http/https yang valid.';

    protected const MSG_TAUTAN_MAKS = 'Tautan hasil pekerjaan maksimal 255 karakter.';

    protected const MSG_GAGAL_SIMPAN = 'Hasil pekerjaan gagal disimpan. Silakan coba lagi.';

    protected const MSG_BERKAS_TIDAK_ADA = 'Berkas hasil pekerjaan tidak ditemukan.';

    /** Pesan penolakan per status kesepakatan (BR-31-03). */
    protected const MSG_STATUS_KESEPAKATAN = [
        'draft' => 'Kesepakatan belum aktif. Hasil pekerjaan dapat diserahkan setelah kesepakatan disetujui.',
        'sent' => 'Kesepakatan belum aktif. Hasil pekerjaan dapat diserahkan setelah kesepakatan disetujui.',
        'rejected' => 'Kesepakatan ditolak sehingga hasil pekerjaan tidak dapat diserahkan.',
        'completed' => 'Kesepakatan sudah selesai. Hasil pekerjaan tidak dapat diserahkan lagi.',
        'cancelled' => 'Kesepakatan sudah dibatalkan. Hasil pekerjaan tidak dapat diserahkan.',
    ];

    // ------------------------------------------------------------------
    // Persiapan
    // ------------------------------------------------------------------

    /** Pilih Chrome langsung agar pencarian browser bawaan proyek tidak memilih Brave. */
    protected static function resolveBrowserBinary(): ?string
    {
        $path = env('DUSK_CHROME_BINARY');
        if ($path && ! is_file($path)) {
            throw new \RuntimeException('DUSK_CHROME_BINARY tidak ditemukan.');
        }

        return $path ?: null;
    }

    /** PBI-31–33 tidak boleh beralih ke SQLite walau server MySQL mati. */
    protected static function configureDatabaseFallback(): void
    {
        $root = dirname(__DIR__, 3);
        // Artisan Dusk mengganti .env selama proses. Membaca .env.dusk.local langsung
        // dapat meloloskan PHPUnit yang sebenarnya masih memakai database manual.
        $config = \Dotenv\Dotenv::createArrayBacked($root, '.env')->safeLoad();
        if (($config['DB_CONNECTION'] ?? null) !== 'mysql'
            || ($config['DB_DATABASE'] ?? null) !== 'proyekkita_dusk'
            || ($config['DUSK_JEDA'] ?? null) !== '500'
            || ! in_array($config['APP_ENV'] ?? null, ['local', 'testing', 'dusk'], true)) {
            throw new \RuntimeException('Jalankan melalui artisan dusk dengan MySQL proyekkita_dusk dan DUSK_JEDA=500.');
        }

        $socket = @fsockopen($config['DB_HOST'] ?? '127.0.0.1', (int) ($config['DB_PORT'] ?? 3306), $errno, $error, 2);
        if (! $socket) {
            throw new \RuntimeException('MySQL proyekkita_dusk tidak terjangkau. SQLite tidak digunakan.');
        }
        fclose($socket);
    }

    /** Jangan gunakan ulang php artisan serve yang bisa masih terhubung ke DB manual. */
    protected static function ensureLocalServerStarted(): void
    {
        if (! static::$serveProcess?->isRunning()) {
            $socket = @fsockopen('127.0.0.1', 8000, $errno, $error, 0.3);
            if (is_resource($socket)) {
                fclose($socket);
                throw new \RuntimeException('Port 8000 sedang digunakan. Hentikan server manual sebelum menjalankan Dusk.');
            }
        }
        parent::ensureLocalServerStarted();
        if (! static::$serveProcess?->isRunning()) {
            throw new \RuntimeException('Server khusus Dusk gagal berjalan di port 8000.');
        }
    }

    public function setUpPersiapanPenyerahanE2E(): void
    {
        if (! app()->environment(['local', 'testing', 'dusk']) || config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== 'proyekkita_dusk'
            || (int) env('DUSK_JEDA') !== 500) {
            throw new \RuntimeException('Konfigurasi Laravel berbeda dari Dusk. Periksa cache konfigurasi dan variabel sistem.');
        }
        if (! static::runningInSail() && ! in_array(rtrim(config('app.url'), '/'), ['http://127.0.0.1:8000', 'http://localhost:8000'], true)) {
            throw new \RuntimeException('APP_URL harus mengarah ke server Dusk lokal di port 8000.');
        }
        $db = DB::connection();
        if ($db->getDriverName() !== 'mysql' || $db->getDatabaseName() !== 'proyekkita_dusk'
            || $db->selectOne('select database() as db', [], false)->db !== 'proyekkita_dusk') {
            throw new \RuntimeException('Koneksi aktual atau jeda berbeda dari konfigurasi Dusk PBI-31–33.');
        }
        $this->duskStepPauseMs = (int) env('DUSK_JEDA');
    }

    /** Susun dan kirim lewat UI PBI-24. Kandidat menanggapi di PBI-25. */
    private function buatKesepakatanDiBrowser(Browser $browser, array $kandidat, int $proyek, int $lamaran, array $opsi): int
    {
        $status = $opsi['status'] ?? 'active';
        $this->assertContains($status, ['draft', 'sent', 'active', 'rejected']);
        $this->masukSebagaiUmkm($browser);
        $this->bukaSeleksiProyek($browser, $proyek)
            ->waitFor("@lihat-pelamar-{$lamaran}")->click("@lihat-pelamar-{$lamaran}")
            ->waitFor('@susun-kesepakatan')->press('@susun-kesepakatan')
            ->waitFor('@form-kesepakatan');
        $id = $this->idDariUrl($browser, '#/umkm/kesepakatan/(\d+)/susun#');
        if ($status !== 'draft') {
            $browser->type('@ruang-lingkup', 'Rancang katalog digital dan label untuk tiga varian produk.')
                ->type('@hasil-diserahkan', 'Katalog PDF dan desain label siap cetak.')
                ->type('@batas-revisi', (string) ($opsi['revision_limit'] ?? 2));
            $browser->driver->executeScript("document.getElementById('deadline').value = arguments[0];", [
                $opsi['deadline'] ?? Carbon::today()->addDays(30)->toDateString(),
            ]);
            $browser->press('@kirim-kesepakatan')->waitForLocation("/umkm/kesepakatan/{$id}")
                ->waitFor('@detail-kesepakatan')->pause($this->duskStepPauseMs);
        }
        $this->keluar($browser);

        if (in_array($status, ['active', 'rejected'], true)) {
            $this->masukSebagaiKandidat($browser, $kandidat);
            $browser->visitRoute('kandidat.kesepakatan.tanggapi', $id)->waitFor('@form-tanggapan');
            if ($status === 'active') {
                $browser->click('@opsi-setujui')->check('@pemahaman');
            } else {
                $browser->click('@opsi-tolak')->type('@alasan-penolakan', 'Tenggat tidak sesuai jadwal pengerjaan.');
            }
            $browser->press('@kirim-tanggapan')->waitFor('@detail-kesepakatan')->pause($this->duskStepPauseMs);
            $this->keluar($browser);
        }

        $this->assertSame($status, DB::table('agreements')->where('id', $id)->where('application_id', $lamaran)->value('status'));
        return $id;
    }

    /** Sesi pihak lain terpisah agar tab penyerahan/peninjauan tetap terbuka. */
    protected function batalkanLewatUi(Browser $lain, array $kandidat, int $id): void
    {
        $this->masukSebagaiUmkm($lain);
        $lain->visitRoute('umkm.kesepakatan.show', $id)->waitFor('@ajukan-pembatalan')
            ->click('@ajukan-pembatalan')->waitFor('@input-alasan-pembatalan')
            ->type('@input-alasan-pembatalan', 'Jadwal proyek tidak dapat dilanjutkan.')
            ->press('@kirim-pembatalan')->waitFor('@info-pembatalan-menunggu');
        $this->keluar($lain);
        $this->masukSebagaiKandidat($lain, $kandidat);
        $lain->visitRoute('kandidat.kesepakatan.show', $id)->waitFor('@tanggapi-pembatalan')
            ->click('@tanggapi-pembatalan')->waitFor('@opsi-setujui-pembatalan')
            ->click('@opsi-setujui-pembatalan')->press('@kirim-tanggapan-pembatalan')
            ->waitForText(\App\Services\AgreementCancellationService::APPROVED_MESSAGE);
        $this->keluar($lain);
        $this->assertSame('cancelled', DB::table('agreements')->where('id', $id)->value('status'));
    }

    protected function buktiTerminTersedia(): bool
    {
        $path = (string) env('DUSK_BUKTI_TERMIN');

        return is_file($path) && is_readable($path);
    }

    /** Jalankan tahap pembayaran hanya dengan bukti uji yang tersedia di luar repository. */
    protected function selesaikanLewatUi(Browser $browser, array $kandidat, int $id): void
    {
        $bukti = (string) env('DUSK_BUKTI_TERMIN');
        if (! $this->buktiTerminTersedia()) {
            $this->markTestIncomplete('Tahap Selesai memerlukan DUSK_BUKTI_TERMIN berupa berkas uji yang sah.');
        }
        $this->masukSebagaiUmkm($browser);
        $browser->visitRoute('umkm.kesepakatan.pembayaran.index', $id)->waitFor('#payment_term_id');
        $term = $browser->attribute('#payment_term_id option:not([value=""])', 'value');
        $this->tandaiHalamanLama($browser);
        $browser->select('payment_term_id', $term)->attach('proof_file', $bukti)->press('#form button[type=submit]');
        $this->tungguHalamanBaru($browser);
        $payment = DB::table('payments')->where('agreement_id', $id)->where('payment_term_id', $term)->value('id');
        $this->assertNotNull($payment);
        $this->keluar($browser);
        $this->masukSebagaiKandidat($browser, $kandidat);
        $browser->visitRoute('kandidat.pembayaran.index', ['tinjau' => $payment])->waitFor('@tombol-konfirmasi');
        $this->tandaiHalamanLama($browser);
        $browser->press('@tombol-konfirmasi');
        $this->tungguHalamanBaru($browser);
        $this->assertSame('completed', DB::table('agreements')->where('id', $id)->value('status'));
        $this->keluar($browser);
    }

    protected function siapkanKesepakatanLewatUi(Browser $browser, array $kandidat, array $rencana, string $tc): array
    {
        $kode = $this->kodeUnik();
        $judul = [];
        foreach (array_keys($rencana) as $label) {
            $judul[$label] = "Dusk {$tc} {$label} {$kode}";
        }

        $proyek = $this->terbitkanProyek($browser, array_values($judul));
        $this->kandidatMelamarLewatUi($browser, $kandidat, array_values($judul));
        $this->umkmMemutuskanLewatUi(
            $browser,
            $kandidat['nama'],
            array_map(fn (string $j) => [$proyek[$j], 'accept', null], array_values($judul))
        );

        $hasil = [];
        foreach ($rencana as $label => $kolom) {
            $j = $judul[$label];
            $lamaran = $this->lamaranDb($kandidat['email'], $proyek[$j]);
            $this->assertNotNull($lamaran, "Lamaran untuk {$j} tidak ditemukan.");
            $this->assertSame('accepted', $lamaran->status, "Lamaran {$j} belum diterima lewat UI.");

            $hasil[$label] = [
                'judul' => $j,
                'proyek' => (int) $proyek[$j],
                'lamaran' => (int) $lamaran->id,
                'kesepakatan' => $this->buatKesepakatanDiBrowser($browser, $kandidat, (int) $proyek[$j], (int) $lamaran->id, $kolom),
            ];
        }

        return $hasil;
    }

    /** Acuan opsional berupa penyerahan dari UI yang berkasnya memang telah hilang. */
    protected function penyerahanTanpaBerkasFisik(): object
    {
        $row = DB::table('submissions')->where('id', (int) env('DUSK_PENYERAHAN_HILANG'))
            ->whereNotNull('file_path')->first();
        if (! $row || Storage::disk('local')->exists($row->file_path)) {
            $this->markTestIncomplete('Akses silang diperiksa. Perlu DUSK_PENYERAHAN_HILANG tanpa menghapus berkas.');
        }

        return $row;
    }

    /** Jalur alternatif dari kartu Lamaran Saya. */
    protected function bukaPenyerahanHasil(Browser $browser, string $judulProyek): Browser
    {
        $this->bukaLamaranSaya($browser);
        $lamaranId = $this->idLamaranDariKartu($browser, $judulProyek);

        $this->tandaiHalamanLama($browser);
        $browser->click("@penyerahan-hasil-{$lamaranId}");

        return $this->tungguHalamanBaru($browser)
            ->waitFor('@halaman-penyerahan')
            ->assertSee('Penyerahan Hasil Pekerjaan')
            ->assertSeeIn('@judul-proyek', $judulProyek);
    }

    protected function urlPenyerahan(int $kesepakatanId): string
    {
        return "/kandidat/kesepakatan/{$kesepakatanId}/penyerahan";
    }

    protected function urlBerkas(int $kesepakatanId, int $penyerahanId): string
    {
        return "/kandidat/kesepakatan/{$kesepakatanId}/penyerahan/{$penyerahanId}/berkas";
    }

    /**
     * Mengisi form penyerahan. null = biarkan kolom kosong. Teks panjang (> 200) atau berisi karakter di luar BMP
     * (emoji) diisi lewat script karena ChromeDriver tidak dapat mengetik karakter tersebut; event input tetap dipicu.
     */
    protected function isiFormPenyerahan(Browser $browser, ?string $berkas, ?string $tautan, ?string $deskripsi): Browser
    {
        $browser->waitFor('@form-penyerahan');

        if ($berkas !== null) {
            $browser->attach('@input-berkas', $berkas)->waitFor('@berkas-terpilih');
        }

        if ($tautan !== null) {
            $this->isiTeks($browser, '@tautan-hasil', $tautan);
        }

        if ($deskripsi !== null) {
            $this->isiTeks($browser, '@deskripsi-hasil', $deskripsi);
        }

        return $browser;
    }

    protected function isiTeks(Browser $browser, string $dusk, string $nilai): Browser
    {
        if ($nilai === '') {
            return $browser->clear($dusk);
        }

        if (mb_strlen($nilai) <= 200 && ! preg_match('/[\x{10000}-\x{10FFFF}]/u', $nilai)) {
            return $browser->clear($dusk)->type($dusk, $nilai);
        }

        $browser->script(sprintf(
            "(() => { const el = document.querySelector('[dusk=\"%s\"]'); el.value = %s; el.dispatchEvent(new Event('input', {bubbles: true})); })();",
            ltrim($dusk, '@'),
            json_encode($nilai, JSON_UNESCAPED_UNICODE)
        ));

        return $browser;
    }

    /** Klik "Kirim Versi n" lalu menunggu halaman hasil redirect dimuat. */
    protected function kirimPenyerahan(Browser $browser): Browser
    {
        $this->tandaiHalamanLama($browser);
        $browser->press('@kirim-penyerahan');

        return $this->tungguHalamanBaru($browser)->waitFor('@halaman-penyerahan');
    }

    /** Menyerahkan Versi 1 lewat UI (dipakai sebagai precondition test lain). */
    protected function serahkanVersi1LewatUi(Browser $browser, string $judulProyek, ?string $berkas, ?string $tautan, string $deskripsi): void
    {
        $this->bukaPenyerahanHasil($browser, $judulProyek);
        $this->isiFormPenyerahan($browser, $berkas, $tautan, $deskripsi);
        $this->kirimPenyerahan($browser)->assertSee(self::MSG_SUKSES_V1);
    }

    /** Request langsung ke route penyerahan dari halaman saat ini (tanpa berkas), memakai helper existing. */
    protected function kirimPenyerahanLangsung(Browser $browser, int $kesepakatanId, array $isian): Browser
    {
        return $this->kirimFormManipulasi($browser, 'POST', $this->urlPenyerahan($kesepakatanId), $isian);
    }

    /**
     * Mengganti nama berkas yang sudah dipilih di input (DataTransfer) agar nama yang tidak valid di sistem berkas
     * Windows (mis. berisi < >) tetap dapat diuji.
     */
    protected function gantiNamaBerkasTerpilih(Browser $browser, string $namaBaru): Browser
    {
        $browser->script(sprintf(
            "(() => { const input = document.querySelector('[dusk=\"input-berkas\"]'); const f = input.files[0];"
            .' const dt = new DataTransfer(); dt.items.add(new File([f], %s, {type: f.type}));'
            ." input.files = dt.files; input.dispatchEvent(new Event('change', {bubbles: true})); })();",
            json_encode($namaBaru)
        ));

        return $browser->waitForTextIn('@nama-berkas-terpilih', $namaBaru);
    }

    /**
     * Mengambil URL lewat fetch() dari browser (memakai sesi login yang sama) dan mengembalikan status serta header.
     *
     * @return array{status: int, disposition: string, nosniff: string, type: string}
     */
    protected function ambilLewatBrowser(Browser $browser, string $url): array
    {
        $hasil = $browser->driver->executeAsyncScript(
            'const [url, selesai] = arguments;'
            ."fetch(url, {credentials: 'same-origin'}).then(r => selesai({status: r.status,"
            ." disposition: r.headers.get('content-disposition') || '', nosniff: r.headers.get('x-content-type-options') || '',"
            ." type: r.headers.get('content-type') || ''})).catch(e => selesai({status: 0, disposition: '', nosniff: '', type: String(e)}));",
            [$url]
        );

        return [
            'status' => (int) ($hasil['status'] ?? 0),
            'disposition' => (string) ($hasil['disposition'] ?? ''),
            'nosniff' => (string) ($hasil['nosniff'] ?? ''),
            'type' => (string) ($hasil['type'] ?? ''),
        ];
    }

    /** Halaman galat 404 atau 405 (route ubah/hapus versi memang tidak tersedia). */
    protected function assertHalamanGalat404Atau405(Browser $browser): void
    {
        $teks = $browser->driver->findElement(\Facebook\WebDriver\WebDriverBy::tagName('body'))->getText();

        $this->assertTrue(
            (str_contains($teks, '404') && stripos($teks, 'Not Found') !== false)
                || (str_contains($teks, '405') && stripos($teks, 'Method Not Allowed') !== false),
            'Halaman tidak menampilkan galat 404 Not Found / 405 Method Not Allowed.'
        );
    }

    // ------------------------------------------------------------------
    // Pembacaan database dan storage (verifikasi tambahan)
    // ------------------------------------------------------------------

    /** @return list<object> */
    protected function penyerahanDb(int $kesepakatanId): array
    {
        return DB::table('submissions')->where('agreement_id', $kesepakatanId)->orderBy('version_number')->get()->all();
    }

    /** Berkas di disk privat untuk satu kesepakatan. */
    protected function berkasPenyerahanDisk(int $kesepakatanId): array
    {
        return Storage::disk('local')->allFiles("submissions/{$kesepakatanId}");
    }

    /** Format waktu yang diharapkan di Riwayat Versi, dari nilai submitted_at (UTC) di database. */
    protected function waktuVersiDiharapkan(string $submittedAt): string
    {
        return 'Diserahkan '.Carbon::parse($submittedAt, 'UTC')->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H.i').' WIB';
    }
}
