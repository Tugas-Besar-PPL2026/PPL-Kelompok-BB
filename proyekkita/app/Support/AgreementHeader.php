<?php

namespace App\Support;

use App\Models\Agreement;
use Carbon\CarbonInterface;

/**
 * Bagian yang sama di halaman-halaman kesepakatan: pihak-pihak kesepakatan (proyek, UMKM, kandidat)
 * dan format waktu WIB. Dipakai halaman progres, penyerahan, tinjau hasil, detail, pembatalan, pembayaran, dan evaluasi.
 */
class AgreementHeader
{
    /** Zona waktu tampilan. Data disimpan UTC. */
    public const TIMEZONE = 'Asia/Jakarta';

    /** Proyek, nama UMKM, dan nama kandidat kesepakatan ('-' kalau profil tidak ada). */
    public static function parties(Agreement $agreement): array
    {
        $models = self::profiles($agreement);

        return [
            'project' => $models['project'],
            'umkmName' => $models['umkm']?->displayName() ?? '-',
            'candidateName' => $models['candidate']?->displayName() ?? '-',
        ];
    }

    /** Contoh: "25 Nov 2026, 21.05 WIB" (data disimpan UTC, ditampilkan WIB). */
    public static function wib(CarbonInterface $value): string
    {
        $waktu = $value->copy()->timezone(self::TIMEZONE);

        return $waktu->locale('id')->translatedFormat('j M Y, H.i').' WIB';
    }

    /** Contoh: "25 Nov 2026", tanggal menurut WIB. */
    public static function wibDate(CarbonInterface $value): string
    {
        return SelectionPresenter::date($value->copy()->timezone(self::TIMEZONE));
    }

    /** Profil proyek, kandidat, dan UMKM kesepakatan, untuk halaman detail, susun, dan pembatalan. */
    public static function models(Agreement $agreement): array
    {
        return self::profiles($agreement);
    }

    /**
     * Nama dan id akun salah satu pihak kesepakatan: UMKM ($umkm = true) atau kandidat ($umkm = false).
     *
     * @return array{name: string, user_id: ?int}
     */
    public static function party(Agreement $agreement, bool $umkm): array
    {
        $agreement->loadMissing(['application.candidateProfile', 'application.project.umkmProfile']);

        $profil = self::profiles($agreement)[$umkm ? 'umkm' : 'candidate'];

        return ['name' => (string) ($profil?->displayName() ?? ($umkm ? 'UMKM' : 'Kandidat')), 'user_id' => $profil?->ownerId()];
    }

    /** @return array{project: ?\App\Models\Project, candidate: ?\App\Models\CandidateProfile, umkm: ?\App\Models\UmkmProfile} */
    private static function profiles(Agreement $agreement): array
    {
        $application = $agreement->application;
        $project = $application?->project;

        return ['project' => $project, 'candidate' => $application?->candidateProfile, 'umkm' => $project?->umkmProfile];
    }
}
