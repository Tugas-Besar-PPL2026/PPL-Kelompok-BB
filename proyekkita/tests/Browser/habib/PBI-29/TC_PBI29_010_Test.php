<?php

namespace Tests\Browser\habib\PBI29;

use App\Enums\AgreementStatus;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\habib\Concerns\MelaporkanProgresE2E;
use Tests\DuskTestCase;

/**
 * TC-PBI29-010 (Dusk): Pengecekan pelaporan pada kesepakatan yang tidak Aktif.
 * Kesepakatan berstatus Ditolak/Selesai/Dibatalkan diperiksa lewat Chrome sungguhan (dapat dibuka
 * lewat tab Ditolak/Dibatalkan atau Selesai pada menu Kesepakatan & Progres). Status Draf dan
 * Dikirim tidak pernah tampil sebagai kartu yang bisa dibuka kandidat di halaman itu (Draf memang
 * tidak pernah ditampilkan ke kandidat; Dikirim mengarah ke halaman Tanggapi, bukan halaman ini),
 * sehingga pengiriman langsung lewat klien HTTP dipakai untuk keduanya -- sesuai precondition excel
 * sendiri yang menyebut "alat uji HTTP (mis. Postman) atau DevTools" untuk kasus ini.
 */
class TC_PBI29_010_Test extends DuskTestCase
{
    use DatabaseMigrations;
    use MelaporkanProgresE2E;

    public function test_TC_PBI29_010_kesepakatan_ditolak_tidak_menampilkan_form_dan_menolak_pengiriman(): void
    {
        $agreement = $this->makeAgreement(AgreementStatus::Rejected);
        $candidate = $this->candidateOf($agreement);

        $this->browse(function (Browser $browser) use ($candidate, $agreement) {
            $this->bukaDetailKandidatViaMenu($browser, $candidate, $agreement, 'closed')
                ->assertDontSee('Kirim Pembaruan Progres')
                ->assertSeeIn('@info-progres', 'Kesepakatan ditolak sehingga progres tidak dapat dilaporkan.')
                ->screenshot('TC_PBI29_010_ditolak_tanpa_form');
        });

        $this->disableCsrf();
        $this->actingAs($candidate)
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
        $completed = $this->makeAgreement(AgreementStatus::Completed);
        $cancelled = $this->makeAgreement(AgreementStatus::Cancelled);

        $this->browse(function (Browser $browser) use ($completed, $cancelled) {
            $this->bukaDetailKandidatViaMenu($browser, $this->candidateOf($completed), $completed, 'completed')
                ->assertDontSee('Kirim Pembaruan Progres')
                ->assertSeeIn('@info-progres', 'Kesepakatan sudah selesai. Progres tidak dapat dilaporkan lagi.')
                ->screenshot('TC_PBI29_010_selesai_tanpa_form');

            $this->bukaDetailKandidatViaMenu($browser, $this->candidateOf($cancelled), $cancelled, 'closed')
                ->assertDontSee('Kirim Pembaruan Progres')
                ->assertSeeIn('@info-progres', 'Kesepakatan sudah dibatalkan. Progres tidak dapat dilaporkan.')
                ->screenshot('TC_PBI29_010_dibatalkan_tanpa_form');
        });

        $this->disableCsrf();
        $this->actingAs($this->candidateOf($completed))
            ->post(route('kandidat.kesepakatan.progres.store', $completed), ['percentage' => 50, 'note' => 'Lanjut.'])
            ->assertSessionHas('error', 'Kesepakatan sudah selesai. Progres tidak dapat dilaporkan lagi.');

        $this->actingAs($this->candidateOf($cancelled))
            ->post(route('kandidat.kesepakatan.progres.store', $cancelled), ['percentage' => 50, 'note' => 'Lanjut.'])
            ->assertSessionHas('error', 'Kesepakatan sudah dibatalkan. Progres tidak dapat dilaporkan.');

        $this->assertDatabaseCount('progress_updates', 0);
    }
}
