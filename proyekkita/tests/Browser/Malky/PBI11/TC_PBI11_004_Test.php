<?php

namespace Tests\Browser\Malky\PBI11;

use App\Enums\ProjectStatus;
use App\Models\Notification;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI11-004 | Update - Ajukan ulang | Positif
 * Proyek berstatus Perlu Perbaikan diperbaiki lalu diajukan ulang
 */
class TC_PBI11_004_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi11_004_proyek_perlu_perbaikan_diajukan_ulang(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $admins = $this->buatDuaAdmin();
        $project = $this->buatProyekAwal($umkm, ['status' => ProjectStatus::RevisionRequested]);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->perbaikiProyek($this->masuk($browser, $umkm), $project)
                ->type('description', self::DESKRIPSI_PERBAIKAN);
            $this->tinjauAjukan($browser)
                ->waitFor('@status-proyek', 15)
                ->assertSeeIn('@status-proyek', 'Perlu Perbaikan');
            $this->ajukan($browser)
                ->assertSee('Proyek diajukan dan menunggu moderasi admin.')
                ->assertSeeIn('@status-proyek', 'Menunggu Moderasi');
        });

        $this->assertSame(ProjectStatus::PendingReview, $project->refresh()->status);
        $this->assertSame(self::DESKRIPSI_PERBAIKAN, $project->description);

        foreach ($admins as $admin) {
            $this->assertSame(1, Notification::where('user_id', $admin->id)->count());
        }
    }
}
