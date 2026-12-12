<?php

namespace App\Http\Controllers;

use App\Exceptions\ProgressUpdateNotAllowedException;
use App\Http\Requests\ProgressUpdateRequest;
use App\Models\Agreement;
use App\Services\ProgressUpdateService;
use Illuminate\Http\RedirectResponse;

/**
 * [PBI-29 / FR-13] Kandidat melaporkan progres pekerjaan dari halaman Kesepakatan & Progres (PBI-26).
 *
 * Hak akses: AgreementPolicy::respond (kandidat pemilik lamaran), sama seperti halaman detail PBI-26.
 * Bukan pemilik -> 403 (K-04). Kesepakatan tidak ada -> 404 (route model binding).
 * Tampilan form, bilah progres, dan Riwayat Progres ada di kandidat.kesepakatan.show (AgreementController),
 * memakai ulang ProgressUpdateService::page(); controller ini hanya menangani penyimpanan laporan.
 */
class ProgressUpdateController extends Controller
{
    public function __construct(private ProgressUpdateService $progress) {}

    public function store(ProgressUpdateRequest $request, Agreement $agreement): RedirectResponse
    {
        $back = redirect()->route('kandidat.kesepakatan.show', $agreement);

        try {
            $this->progress->report($agreement, $request->percentageValue(), $request->noteValue());
        } catch (ProgressUpdateNotAllowedException $e) {
            return $back->with('error', $e->getMessage())->withInput();
        }

        return $back->with('success', 'Pembaruan progres berhasil dikirim.');
    }
}
