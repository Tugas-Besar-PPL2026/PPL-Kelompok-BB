<?php

namespace Tests\Browser\Malky\PBI22;

use Laravel\Dusk\Browser;
use Tests\Browser\Malky\UbahProyekDuskTestCase;

/**
 * TC-PBI22-001 | Read - Buka Ubah Proyek | Positif
 * Tombol Ubah Proyek membuka form proyek Dipublikasikan dengan data tersimpan
 */
class TC_PBI22_001_Test extends UbahProyekDuskTestCase
{
    public function test_tc_pbi22_001_tombol_ubah_proyek_membuka_form_dengan_data_tersimpan(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project)
                ->assertSeeIn('@status-proyek', 'Dipublikasikan')
                ->assertSeeIn('@info-proyek', '4 pelamar')
                ->assertInputValue('title', self::JUDUL)
                ->assertSelected('category_id', (string) $this->kategori('Desain Grafis & Branding')->id)
                ->assertChecked('skills[]', (string) $this->keterampilan('Desain Kemasan')->id)
                ->assertChecked('skills[]', (string) $this->keterampilan('Figma')->id)
                ->assertNotChecked('skills[]', (string) $this->keterampilan('Copywriting')->id)
                ->assertInputValue('description', self::DESKRIPSI)
                ->assertInputValue('quota', '2')
                ->assertInputValue('#kompensasi-terkunci', 'Rp2.500.000 · 2 termin')
                ->assertDisabled('#kompensasi-terkunci')
                ->assertSee('Kompensasi dan termin tidak bisa diubah setelah proyek dipublikasikan.');
        });
    }
}
