<?php

namespace App\Http\Controllers;

use App\Services\CandidateHistoryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * [PBI-39 / FR-xx] Halaman Riwayat & Evaluasi (Kandidat): riwayat pengalaman kerja (proyek selesai)
 * dan evaluasi yang kandidat berikan ke UMKM. Hanya membaca data lewat CandidateHistoryService.
 */
class CandidateHistoryController extends Controller
{
    public function __construct(private CandidateHistoryService $history) {}

    public function index(Request $request): View
    {
        $profile = $request->user()->candidateProfile;
        $tab = $request->query('tab') === 'evaluasi' ? 'evaluasi' : 'proyek';

        return view('kandidat.riwayat.index', [
            'tab' => $tab,
            'counts' => $this->history->counts($profile),
            'stats' => $this->history->stats($profile),
            'projects' => $tab === 'proyek' ? $this->history->projects($profile) : null,
            'given' => $tab === 'evaluasi' ? $this->history->givenEvaluations($profile) : null,
        ]);
    }
}
