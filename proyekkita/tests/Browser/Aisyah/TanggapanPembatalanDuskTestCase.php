<?php

namespace Tests\Browser\Aisyah;

use App\Enums\PaymentStatus;
use App\Models\Agreement;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\PaymentTerm;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;

/**
 * Dasar test Dusk PBI-28 (Menanggapi Permintaan Pembatalan Kesepakatan) milik Aisyah.
 * File ini BUKAN Test Case (nama file tidak berakhiran Test.php).
 *
 * Mewarisi PembatalanDuskTestCase (PBI-27), sehingga precondition dibuat LEWAT UI BROWSER:
 *   kesepakatan Aktif (PBI-24/25) -> salah satu pihak mengajukan pembatalan (PBI-27) -> skenario tanggapan.
 * Laporan progres (PBI-29), penyerahan hasil (PBI-31), dan permintaan revisi (PBI-32) juga dibuat lewat UI.
 *
 * Database hanya DIBACA untuk verifikasi, dengan satu pengecualian yang ditulis jelas:
 *   - aturPembayaranLangsung(): status termin "Menunggu Konfirmasi", "Dikonfirmasi Diterima", dan
 *     "Dilaporkan Belum Diterima" belum punya alur UI (konfirmasi/laporan kandidat belum dibuat), jadi baris
 *     pembayaran disiapkan langsung di database testing sesuai precondition test case.
 */
abstract class TanggapanPembatalanDuskTestCase extends PembatalanDuskTestCase
{
    protected const CATATAN_SETUJU = 'Saya setuju, terima kasih atas kerja samanya.';

    protected const CATATAN_TOLAK_KANDIDAT = 'Desain sudah 70% selesai, saya ingin menyelesaikan proyek sesuai kesepakatan.';

    protected const PESAN_DISETUJUI = 'Pembatalan disetujui. Kesepakatan sekarang berstatus Dibatalkan.';

    protected const PESAN_DITOLAK = 'Pembatalan ditolak. Kesepakatan tetap Aktif.';

    protected const PESAN_SUDAH_DITANGGAPI = 'Pengajuan pembatalan ini sudah ditanggapi.';

    /* =========================================================================================
     |  Persiapan data lewat UI
     * ========================================================================================= */

    /**
     * Kesepakatan Aktif + pengajuan pembatalan Menunggu Tanggapan oleh $pengaju ('umkm' | 'kandidat').
     *
     * @return array{umkm: array, proyek: array, daftar: array, kandidat: array, kesepakatan: int, pengajuan: int, pengaju: array, penanggap: array}
     */
    protected function siapkanPengajuanMenunggu(Browser $browser, string $pengaju = 'umkm', ?array $nominalTermin = null): array
    {
        $data = $this->siapkanKesepakatanAktif($browser, 1, $nominalTermin);
        $data['pengaju'] = $pengaju === 'umkm' ? $data['umkm'] : $data['kandidat'];
        $data['penanggap'] = $pengaju === 'umkm' ? $data['kandidat'] : $data['umkm'];

        $alasan = $pengaju === 'umkm' ? self::ALASAN_UMKM : self::ALASAN_KANDIDAT;
        $this->ajukanSebagai($browser, $data['pengaju'], $data['kesepakatan'], $alasan);
        $data['pengajuan'] = $this->idPengajuanMenunggu($data['kesepakatan']);

        return $data;
    }

    /**
     * Satu UMKM, satu kandidat, dua kesepakatan Aktif (proyek A dan B), dan UMKM sudah mengajukan pembatalan
     * pada keduanya (TC-PBI28-005, 010).
     *
     * @return array{umkm: array, kandidat: array, proyekA: array, proyekB: array, A: int, B: int, pengajuanA: int, pengajuanB: int}
     */
    protected function siapkanDuaPengajuanKandidatSama(Browser $browser): array
    {
        $umkm = $this->siapkanUmkmTerverifikasi($browser, 'UMKM');
        $proyekA = $this->siapkanProyekTerbit($browser, $umkm, self::LABEL_PROYEK.' A', 1, true);
        $proyekB = $this->siapkanProyekTerbit($browser, $umkm, self::LABEL_PROYEK.' B', 1, true);

        $a = $this->tambahKesepakatan($browser, $umkm, $proyekA, 'K1', 'aktif');
        $kandidat = $a['kandidat'];
        $b = $this->tambahKesepakatan($browser, $umkm, $proyekB, 'K1', 'aktif', kandidat: $kandidat);

        $this->ajukanSebagai($browser, $umkm, $a['kesepakatan'], self::ALASAN_UMKM);
        $this->ajukanSebagai($browser, $umkm, $b['kesepakatan'], self::ALASAN_UMKM);

        return [
            'umkm' => $umkm,
            'kandidat' => $kandidat,
            'proyekA' => $proyekA,
            'proyekB' => $proyekB,
            'A' => $a['kesepakatan'],
            'B' => $b['kesepakatan'],
            'pengajuanA' => $this->idPengajuanMenunggu($a['kesepakatan']),
            'pengajuanB' => $this->idPengajuanMenunggu($b['kesepakatan']),
        ];
    }

    /** [PBI-29] Kandidat melaporkan progres lewat form di detail kesepakatan. Diakhiri logout. */
    protected function laporkanProgres(Browser $browser, array $kandidat, int $kesepakatanId, array $laporan): void
    {
        $this->persiapan('kandidat melaporkan '.count($laporan).' progres', function () use ($browser, $kandidat, $kesepakatanId, $laporan) {
            $this->masuk($browser, $kandidat);
            foreach ($laporan as $persen => $catatan) {
                $browser->visit("/kandidat/kesepakatan/{$kesepakatanId}")
                    ->waitFor('@form-progres', 20)
                    ->clear('@input-persentase')
                    ->type('@input-persentase', (string) $persen)
                    ->type('@catatan-progres', $catatan);
                $browser->waitForReload(fn (Browser $b) => $b->click('@kirim-progres'), 20)
                    ->assertSee('Pembaruan progres berhasil dikirim.');
            }
            $this->keluar($browser);
        });
    }

    /** [PBI-31] Kandidat menyerahkan hasil Versi 1 berupa tautan. Diakhiri logout. */
    protected function serahkanHasil(Browser $browser, array $kandidat, int $kesepakatanId): void
    {
        $this->persiapan('kandidat menyerahkan hasil Versi 1', function () use ($browser, $kandidat, $kesepakatanId) {
            $this->masuk($browser, $kandidat);
            $browser->visit("/kandidat/kesepakatan/{$kesepakatanId}/penyerahan")
                ->waitFor('@form-penyerahan', 20)
                ->type('@tautan-hasil', 'https://www.figma.com/file/desain-menu-musiman-kedai')
                ->type('@deskripsi-hasil', 'Draf desain menu musiman: 2 alternatif tata letak dan palet warna.');
            $browser->waitForReload(fn (Browser $b) => $b->click('@kirim-penyerahan'), 30)
                ->assertSee('Hasil pekerjaan Versi 1 berhasil diserahkan');
            $this->keluar($browser);
        });
    }

    /** [PBI-32] UMKM meminta revisi atas versi terbaru lewat halaman Tinjau Hasil. Diakhiri logout. */
    protected function mintaRevisi(Browser $browser, array $umkm, int $kesepakatanId, string $catatan): void
    {
        $this->persiapan('UMKM meminta revisi', function () use ($browser, $umkm, $kesepakatanId, $catatan) {
            $this->masuk($browser, $umkm);
            $browser->visit("/umkm/kesepakatan/{$kesepakatanId}/tinjau")
                ->waitFor('@form-keputusan', 20)
                ->click('@opsi-revisi')
                ->type('@catatan-keputusan', $catatan);
            $browser->waitForReload(fn (Browser $b) => $b->click('@simpan-keputusan-tinjau'), 20)
                ->assertSee('Permintaan revisi untuk Versi 1 berhasil dikirim');
            $this->keluar($browser);
        });
    }

    /**
     * PENGECUALIAN (bukan lewat UI): menyiapkan status pembayaran per termin langsung di database testing.
     * $status: [nomor termin => PaymentStatus]. Termin yang tidak disebut tidak diberi baris pembayaran.
     */
    protected function aturPembayaranLangsung(int $kesepakatanId, array $status): void
    {
        $agreement = Agreement::query()->with('application.project')->findOrFail($kesepakatanId);
        $termin = PaymentTerm::query()->where('project_id', $agreement->application->project_id)->get()->keyBy('term_number');

        foreach ($status as $nomor => $nilai) {
            $term = $termin->get($nomor);
            $this->assertNotNull($term, "Termin {$nomor} tidak ada pada proyek.");

            DB::table('payments')->updateOrInsert(
                ['agreement_id' => $kesepakatanId, 'payment_term_id' => $term->id],
                [
                    'amount' => $term->amount,
                    'status' => $nilai->value,
                    'paid_at' => $nilai === PaymentStatus::Pending ? null : now()->toDateString(),
                    'reference_number' => $nilai === PaymentStatus::Pending ? null : "TRF-{$this->stempel}-{$nomor}",
                ]
            );
        }
    }

    /* =========================================================================================
     |  Langkah skenario
     * ========================================================================================= */

    protected function urlPermintaan(string $peran, int $kesepakatanId, int $pengajuanId): string
    {
        return "/{$peran}/kesepakatan/{$kesepakatanId}/pembatalan/{$pengajuanId}";
    }

    /** Detail kesepakatan (lewat menu) -> tombol "Tanggapi Permintaan Pembatalan" -> halaman Permintaan Pembatalan. */
    protected function bukaPermintaanLewatDetail(Browser $browser, string $peran, int $kesepakatanId): Browser
    {
        $this->bukaDetailLewatMenu($browser, $peran, $kesepakatanId);

        return $browser->click('@tanggapi-pembatalan')
            ->waitFor('@halaman-pembatalan', 20)
            ->waitFor('@form-tanggapan-pembatalan', 20);
    }

    /**
     * Menu Notifikasi -> notifikasi pengajuan pembatalan -> "Lihat aktivitas" (detail kesepakatan)
     * -> "Tanggapi Permintaan Pembatalan".
     */
    protected function bukaPermintaanLewatNotifikasi(Browser $browser, int $kesepakatanId, int $penggunaId): Browser
    {
        $notifikasiId = (int) Notification::query()
            ->where('user_id', $penggunaId)
            ->where('type', 'cancellation_requested')
            ->where('related_id', $kesepakatanId)
            ->latest('id')
            ->value('id');
        $this->assertGreaterThan(0, $notifikasiId, 'Notifikasi pengajuan pembatalan tidak ditemukan.');

        $browser->clickLink('Notifikasi')
            ->waitForLocation('/notifikasi', 20)
            ->waitFor("@notifikasi-{$notifikasiId}", 20)
            ->click("@lihat-aktivitas-{$notifikasiId}")
            ->waitFor('@bagian-pembatalan', 20);

        return $browser->click('@tanggapi-pembatalan')
            ->waitFor('@halaman-pembatalan', 20)
            ->waitFor('@form-tanggapan-pembatalan', 20);
    }

    /** Pilih 'setujui' | 'tolak' pada panel Tanggapan Anda. */
    protected function pilihTanggapan(Browser $browser, string $pilihan): Browser
    {
        return $browser->click("@opsi-{$pilihan}-pembatalan");
    }

    /** Isi catatan tanggapan. $lewatScript untuk teks di atas maxlength 1000 (ditempel, tidak dipotong browser). */
    protected function isiCatatanTanggapan(Browser $browser, string $catatan, bool $lewatScript = false): Browser
    {
        $browser->clear('@input-catatan-tanggapan');

        if ($lewatScript) {
            $browser->script(sprintf(
                "document.querySelector('[dusk=\"input-catatan-tanggapan\"]').value = %s;",
                json_encode($catatan)
            ));
        } elseif ($catatan !== '') {
            $browser->type('@input-catatan-tanggapan', $catatan);
        }

        return $browser;
    }

    /** Klik "Kirim Tanggapan" dan tunggu halaman dimuat ulang. */
    protected function kirimTanggapan(Browser $browser, int $detik = 30): Browser
    {
        return $browser->waitForReload(fn (Browser $b) => $b->click('@kirim-tanggapan-pembatalan'), $detik);
    }

    /* =========================================================================================
     |  Verifikasi database (hanya membaca)
     * ========================================================================================= */

    protected function idPengajuanMenunggu(int $kesepakatanId): int
    {
        $id = (int) $this->pengajuan($kesepakatanId)->firstWhere('status.value', 'pending')?->id;
        $this->assertGreaterThan(0, $id, "Tidak ada pengajuan pembatalan Menunggu Tanggapan pada kesepakatan {$kesepakatanId}.");

        return $id;
    }

    /** @return array<int, string> nomor termin => status pembayaran */
    protected function statusPembayaran(int $kesepakatanId): array
    {
        return Payment::query()
            ->where('agreement_id', $kesepakatanId)
            ->with('paymentTerm')
            ->get()
            ->mapWithKeys(fn (Payment $p) => [(int) $p->paymentTerm->term_number => $p->status instanceof PaymentStatus ? $p->status->value : (string) $p->status])
            ->sortKeys()
            ->all();
    }

    /** Pesan notifikasi hasil tanggapan ($tipe: cancellation_approved | cancellation_rejected) untuk pengguna. */
    protected function pesanNotifikasi(int $kesepakatanId, int $penggunaId, string $tipe): array
    {
        return Notification::query()
            ->where('user_id', $penggunaId)
            ->where('type', $tipe)
            ->where('related_id', $kesepakatanId)
            ->pluck('message')
            ->all();
    }

    /** Jumlah baris riwayat kesepakatan: progres, penyerahan, revisi, pembayaran. */
    protected function jumlahRiwayat(int $kesepakatanId): array
    {
        return [
            'progress_updates' => DB::table('progress_updates')->where('agreement_id', $kesepakatanId)->count(),
            'submissions' => DB::table('submissions')->where('agreement_id', $kesepakatanId)->count(),
            'revision_requests' => DB::table('revision_requests')
                ->whereIn('submission_id', DB::table('submissions')->where('agreement_id', $kesepakatanId)->select('id'))
                ->count(),
            'payments' => DB::table('payments')->where('agreement_id', $kesepakatanId)->count(),
        ];
    }
}
