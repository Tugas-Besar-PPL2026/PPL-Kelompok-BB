<?php

namespace Tests\Browser\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;

/** Khusus PBI-31–33. Jangan ulangi login admin untuk data awal yang sudah valid. */
trait AlurE2EPenyerahan
{
    use AlurE2EProyekKita {
        pastikanUmkmTerverifikasi as private pastikanUmkmTerverifikasiAsal;
    }

    protected function pastikanUmkmTerverifikasi(Browser $browser): void
    {
        $kategoriSiap = DB::table('categories')->where('name', self::KATEGORI_E2E)
            ->where('is_active', true)->exists();
        $skillSiap = DB::table('skills')->where('name', self::KETERAMPILAN_E2E)
            ->where('is_active', true)->exists();
        $umkm = DB::table('users')->where('email', mb_strtolower($this->emailUmkm()))
            ->where('role', 'umkm')->first(['id', 'password']);
        $profilTerverifikasi = $umkm !== null && DB::table('umkm_profiles')
            ->where('user_id', $umkm->id)->where('verification_status', 'verified')->exists();

        if ($kategoriSiap && $skillSiap && $profilTerverifikasi
            && Hash::check($this->sandiUmkm(), $umkm->password)) {
            // Tidak perlu membuka Data Master / Verifikasi UMKM lagi.
            // terbitkanProyek() tetap membuat proyek via UI dan memoderasinya sebagai admin.
            return;
        }

        // Pertahankan alur UI asli bila data awal belum valid. Jangan memaksa lolos.
        $this->pastikanUmkmTerverifikasiAsal($browser);
    }
}
