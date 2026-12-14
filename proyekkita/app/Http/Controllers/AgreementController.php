<?php

namespace App\Http\Controllers;

use App\Enums\AgreementStatus;
use App\Models\Agreement;
use App\Services\AgreementListService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * [PBI-26 / FR-12] Melihat Daftar, Detail, dan Status Kesepakatan (UMKM dan Kandidat), mockup 4.5.24 dan 4.5.25.
 *
 *   umkmIndex / umkmShow           -> umkm/kesepakatan/index      (tabel per tab + detail yang dipilih)
 *   candidateIndex / candidateShow -> kandidat/kesepakatan/index  (kartu per tab + detail yang dipilih)
 *
 * Hak akses: UMKM pemilik proyek (AgreementPolicy::manage), kandidat pemilik lamaran (AgreementPolicy::respond).
 * Bukan pemilik -> 403. ID tidak ada -> 404. Draf tidak pernah terlihat oleh kandidat (404).
 * Draf dibuka di halaman Susun Kesepakatan (PBI-24); kesepakatan Dikirim dibuka kandidat di halaman Tanggapi (PBI-25).
 * Pembayaran dan pembatalan pada mockup adalah PBI lain dan tidak dibuat di sini.
 * [PBI-29] Laporkan Progres Pekerjaan dan Riwayat Progres disisipkan oleh kesepakatan._detail sendiri
 * (lihat ProgressUpdateService::page), controller ini tidak perlu tahu soal PBI-29.
 */
class AgreementController extends Controller
{
    public function __construct(
        private AgreementListService $agreements,
    ) {}

    public function umkmIndex(Request $request): View
    {
        return $this->page(true, $request->query('status'), null);
    }

    public function umkmShow(Agreement $agreement): View|RedirectResponse
    {
        Gate::authorize('manage', $agreement);

        if ($agreement->status === AgreementStatus::Draft) {
            return redirect()->route('umkm.kesepakatan.edit', $agreement);
        }

        return $this->page(true, $this->agreements->tabFor($agreement, AgreementListService::UMKM_TABS), $agreement);
    }

    public function candidateIndex(Request $request): View
    {
        return $this->page(false, $request->query('status'), null);
    }

    public function candidateShow(Agreement $agreement): View|RedirectResponse
    {
        Gate::authorize('respond', $agreement);
        abort_if($agreement->status === AgreementStatus::Draft, 404);

        if ($agreement->status === AgreementStatus::Sent) {
            return redirect()->route('kandidat.kesepakatan.tanggapi', $agreement);
        }

        return $this->page(false, $this->agreements->tabFor($agreement, AgreementListService::CANDIDATE_TABS), $agreement);
    }

    /** Halaman daftar kesepakatan UMKM ($umkm = true) atau kandidat, dengan detail kesepakatan terpilih bila ada. */
    private function page(bool $umkm, ?string $status, ?Agreement $selected): View
    {
        $tabs = $umkm ? AgreementListService::UMKM_TABS : AgreementListService::CANDIDATE_TABS;
        $tab = $this->agreements->tabFromRequest($status, $tabs);
        $user = request()->user();
        $query = $umkm ? $this->agreements->umkmQuery($user) : $this->agreements->candidateQuery($user);

        return view($umkm ? 'umkm.kesepakatan.index' : 'kandidat.kesepakatan.index', [
            'tabs' => $tabs,
            'tab' => $tab,
            'counts' => $this->agreements->counts($query, $tabs),
            'items' => $this->agreements->list($query, $tabs[$tab][1]),
            'detail' => $selected ? $this->agreements->detail($selected) : null,
        ]);
    }
}
