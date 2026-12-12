<?php

namespace Tests\Browser\Aisyah\PBI27;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Aisyah\PembatalanDuskTestCase;

/**
 * TC-PBI27-011 (Negatif) - Kolom status, pengaju, kesepakatan, dan waktu tambahan pada request diabaikan.
 *
 * Request dikirim dari sesi login UMKM yang sah (cookie sesi + token CSRF form), dengan parameter tambahan
 * disisipkan ke form: status=approved, requested_by=ID pengguna lain, agreement_id=ID kesepakatan lain,
 * responded_at=2026-01-01.
 * Expected : Pengajuan tersimpan untuk kesepakatan pada URL dengan requested_by = UMKM login, status pending,
 *            responded_at NULL. Nilai tambahan diabaikan.
 */
#[Group('pbi27')]
#[Group('TC-PBI27-011')]
class TC_PBI27_011_Test extends PembatalanDuskTestCase
{
    public function test_TC_PBI27_011_kolom_tambahan_diabaikan(): void
    {
        $this->browse(function (Browser $browser) {
            $data = $this->siapkanKesepakatanAktif($browser);
            $id = $data['kesepakatan'];
            $penggunaLain = $this->idPengguna($data['kandidat']);
            $kesepakatanLain = $id + 100000;

            // Langkah 1-4: login UMKM.
            $this->masuk($browser, $data['umkm']);
            $this->bukaDetailLewatMenu($browser, 'umkm', $id);
            $this->bukaDialogPembatalan($browser);
            $this->isiAlasan($browser, self::ALASAN_UMKM);

            // Langkah 5: sisipkan parameter tambahan ke form lalu kirim.
            $browser->script(sprintf(<<<'JS'
                const form = document.querySelector('form[data-pembatalan-form]');
                for (const [nama, nilai] of Object.entries(%s)) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = nama;
                    input.value = nilai;
                    form.appendChild(input);
                }
                JS, json_encode([
                'status' => 'approved',
                'requested_by' => (string) $penggunaLain,
                'agreement_id' => (string) $kesepakatanLain,
                'responded_at' => '2026-01-01',
            ])));
            $this->kirimPengajuan($browser);
            $browser->assertSee('Pengajuan pembatalan berhasil dikirim');
            $this->bukti($browser, 'TC_PBI27_011');

            // Langkah 6: periksa data yang tersimpan.
            $pengajuan = $this->pengajuan($id);
            $this->assertCount(1, $pengajuan);
            $this->assertSame($id, (int) $pengajuan[0]->agreement_id);
            $this->assertSame($this->idPengguna($data['umkm']), (int) $pengajuan[0]->requested_by);
            $this->assertSame('pending', $pengajuan[0]->status->value);
            $this->assertNull($pengajuan[0]->responded_at);
            $this->assertCount(0, $this->pengajuan($kesepakatanLain), 'Tidak ada pengajuan untuk ID kesepakatan lain.');
            $this->assertSame('active', $this->statusKesepakatan($id));
        });
    }
}
