<?php

namespace Tests\Browser\habib\PBI29;

use App\Enums\AgreementStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-010: Pengecekan pelaporan pada kesepakatan yang tidak Aktif.
 * Kesepakatan berstatus Ditolak tidak menampilkan form progres dan pengiriman langsung ditolak.
 * Status Draf/Dikirim, Selesai, dan Dibatalkan diuji juga di sini pada level Feature test (M12).
 */
class TC_PBI29_010_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_010_kesepakatan_ditolak_tidak_menampilkan_form_dan_menolak_pengiriman(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreement(AgreementStatus::Rejected);

        $this->actingAs($this->candidateOf($agreement))
            ->get(route('kandidat.kesepakatan.show', $agreement))
            ->assertOk()
            ->assertDontSee('Kirim Pembaruan Progres');

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), [
                'percentage' => 30, 'note' => 'Uji pelaporan pada kesepakatan ditolak.',
            ])
            ->assertSessionHas('error', 'Kesepakatan ditolak sehingga progres tidak dapat dilaporkan.');

        $this->assertDatabaseCount('progress_updates', 0);
    }

    public function test_TC_PBI29_010_status_draf_dan_dikirim_juga_ditolak(): void
    {
        $this->disableCsrf();

        foreach ([AgreementStatus::Draft, AgreementStatus::Sent] as $status) {
            $agreement = $this->makeAgreement($status);

            $this->actingAs($this->candidateOf($agreement))
                ->post(route('kandidat.kesepakatan.progres.store', $agreement), ['percentage' => 30, 'note' => 'Uji status belum aktif.'])
                ->assertSessionHas('error', 'Kesepakatan belum aktif. Progres dapat dilaporkan setelah kesepakatan disetujui.');
        }

        $this->assertDatabaseCount('progress_updates', 0);
    }

    public function test_TC_PBI29_010_status_selesai_dan_dibatalkan_juga_ditolak(): void
    {
        $this->disableCsrf();
        $completed = $this->makeAgreement(AgreementStatus::Completed);
        $this->actingAs($this->candidateOf($completed))
            ->post(route('kandidat.kesepakatan.progres.store', $completed), ['percentage' => 50, 'note' => 'Lanjut.'])
            ->assertSessionHas('error', 'Kesepakatan sudah selesai. Progres tidak dapat dilaporkan lagi.');

        $cancelled = $this->makeAgreement(AgreementStatus::Cancelled);
        $this->actingAs($this->candidateOf($cancelled))
            ->post(route('kandidat.kesepakatan.progres.store', $cancelled), ['percentage' => 50, 'note' => 'Lanjut.'])
            ->assertSessionHas('error', 'Kesepakatan sudah dibatalkan. Progres tidak dapat dilaporkan.');

        $this->assertDatabaseCount('progress_updates', 0);
    }
}

