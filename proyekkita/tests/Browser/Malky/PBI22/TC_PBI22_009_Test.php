<?php

namespace Tests\Browser\Malky\PBI22;
use App\Models\Project;
use Laravel\Dusk\Browser;
use Tests\Browser\Malky\UbahProyekDuskTestCase;

/**
 * TC-PBI22-009 | Exception - Tanpa perubahan | Negatif
 * Simpan Perubahan ditekan tanpa mengubah kolom apa pun
 */
class TC_PBI22_009_Test extends UbahProyekDuskTestCase
{
    public function test_tc_pbi22_009_simpan_tanpa_perubahan_menampilkan_peringatan(): void
    {
        $umkm = $this->buatUmkmKopiNusantara();
        $project = $this->buatProyekTerbit($umkm);
        $this->buatPelamar($project);
        $sebelum = $this->snapshotProyek($project);

        $this->browse(function (Browser $browser) use ($umkm, $project) {
            $this->bukaUbahProyek($this->masuk($browser, $umkm), $project);

            $this->tekan($browser, '@simpan-perubahan')
                ->waitFor('@peringatan', 15)
                ->assertSeeIn('@peringatan', 'Tidak ada perubahan yang disimpan.')
                ->assertPathIs("/umkm/proyek/{$project->id}/perbarui")
                ->assertDontSee('Perubahan proyek disimpan.');
        });

                $this->assertSame($sebelum, $this->snapshotProyek($project), 'Data proyek berubah padahal tidak ada perubahan.');
    }

        /** Isi kolom proyek yang bisa diubah di halaman Ubah Proyek, plus keterampilannya. */
    private function snapshotProyek(Project $project): array
    {
        $fresh = $project->fresh();

        return [
            'kolom' => $fresh->only([
                'title', 'category_id', 'description', 'expected_output',
                'quota', 'total_compensation', 'status',
            ]),
            'tenggat' => $fresh->application_deadline?->toDateString(),
            'target' => $fresh->target_completion_date?->toDateString(),
            'keterampilan' => $fresh->skills()->pluck('skills.id')->sort()->values()->all(),
        ];
    }
}
