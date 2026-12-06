<?php

namespace Tests\Browser\Malky\PBI11;

use App\Enums\ProjectStatus;
use App\Models\Notification;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI11-009 | Exception - Pengajuan ganda | Negatif
 * Proyek yang sama diajukan dari dua jendela browser
 */
class TC_PBI11_009_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi11_009_pengajuan_ganda_dari_dua_jendela_ditolak(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $admins = $this->buatDuaAdmin();
        $project = $this->buatProyekAwal($umkm);

        $this->browse(function (Browser $pertama, Browser $kedua) use ($umkm, $project) {
            // Langkah 1-2: dua jendela membuka halaman Tinjau dan mencentang pernyataan
            $this->bukaHalamanTinjau($this->masuk($pertama, $umkm), $project)->check('@pernyataan');
            $this->bukaHalamanTinjau($this->masuk($kedua, $umkm), $project)->check('@pernyataan');

            // Langkah 3: jendela pertama mengajukan
            $pertama->waitUntilEnabled('@ajukan-moderasi')
                ->clickAndWaitForReload('@ajukan-moderasi')
                ->assertSee('Proyek diajukan dan menunggu moderasi admin.');

            // Langkah 4: jendela kedua mengajukan
            $kedua->waitUntilEnabled('@ajukan-moderasi')
                ->clickAndWaitForReload('@ajukan-moderasi')
                ->assertSeeIn('@error-ajukan', 'Proyek ini sudah diajukan atau sudah diproses admin.');
        });

        $this->assertSame(ProjectStatus::PendingReview, $project->refresh()->status);

        foreach ($admins as $admin) {
            $this->assertSame(1, Notification::where('user_id', $admin->id)->count());
        }
    }
}
