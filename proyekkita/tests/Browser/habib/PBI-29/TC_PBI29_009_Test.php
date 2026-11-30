<?php

namespace Tests\Browser\habib\PBI29;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\habib\Concerns\BuildsProgressTestData;
use Tests\TestCase;

/**
 * TC-PBI29-009: Pengecekan penanganan teks catatan (trimming dan keamanan tampilan).
 * Catatan dengan spasi tepi, tag HTML/script, tanda markdown, dan emoji disimpan sebagai teks
 * dan ditampilkan apa adanya (Blade meng-escape keluaran; lihat M11).
 */
class TC_PBI29_009_Test extends TestCase
{
    use RefreshDatabase;
    use BuildsProgressTestData;

    public function test_TC_PBI29_009_catatan_di_trim_dan_di_escape(): void
    {
        $this->disableCsrf();
        $agreement = $this->makeAgreementWithTwoReports();
        $raw = "  <script>alert('x')</script> Revisi **warna** & 🙂 selesai.  ";
        $expected = "<script>alert('x')</script> Revisi **warna** & 🙂 selesai.";

        $this->actingAs($this->candidateOf($agreement))
            ->post(route('kandidat.kesepakatan.progres.store', $agreement), ['percentage' => 55, 'note' => $raw])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('progress_updates', ['percentage' => 55, 'note' => $expected]);

        $this->actingAs($this->candidateOf($agreement))
            ->get(route('kandidat.kesepakatan.show', $agreement))
            ->assertOk()
            ->assertDontSee('<script>alert', false)
            ->assertSee(e($expected), false);
    }
}

