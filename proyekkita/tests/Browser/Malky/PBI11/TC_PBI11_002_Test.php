<?php

namespace Tests\Browser\Malky\PBI11;

use App\Enums\ProjectStatus;
use App\Models\Notification;
use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\DrafProyekDuskTestCase;

/**
 * TC-PBI11-002 | Create/Update - Ajukan proyek | Positif
 * UMKM mengajukan draf lengkap untuk moderasi
 */
class TC_PBI11_002_Test extends DrafProyekDuskTestCase
{
    public function test_tc_pbi11_002_mengajukan_draf_dan_admin_menerima_notifikasi(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $admins = $this->buatDuaAdmin();

        $this->browse(function (Browser $browser) use ($umkm) {
            $this->isiInformasiProyek($this->bukaFormBuatProyek($this->masuk($browser, $umkm)));
            $this->pilihBertahap($browser, [['1250000', self::TERMIN_1], ['1250000', self::TERMIN_2]]);
            $this->tinjauAjukan($browser)->waitFor('@pernyataan', 15);
            $this->ajukan($browser)
                ->assertSee('Proyek diajukan dan menunggu moderasi admin.')
                ->assertSeeIn('@status-proyek', 'Menunggu Moderasi')
                ->assertMissing('@ajukan-moderasi')
                ->assertMissing('@kembali-ubah')
                ->assertSeeIn('@info-sudah-diajukan', 'tidak dapat diubah atau diajukan ulang');
        });

        $project = Project::sole();
        $this->assertSame(ProjectStatus::PendingReview, $project->status);

        foreach ($admins as $admin) {
            $this->assertSame(1, Notification::where('user_id', $admin->id)
                ->where('message', 'Proyek baru menunggu moderasi: ' . self::JUDUL)->count());
        }
    }
}
