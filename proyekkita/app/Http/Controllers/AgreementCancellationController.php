<?php

namespace App\Http\Controllers;

use App\Enums\AgreementStatus;
use App\Exceptions\AgreementNotAllowedException;
use App\Http\Requests\AgreementCancellationRequest;
use App\Http\Requests\CancellationResponseRequest;
use App\Models\Agreement;
use App\Services\AgreementCancellationService;
use App\Support\AgreementPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

/**
 * [PBI-27, PBI-28 / FR-12] Pembatalan kesepakatan (UMKM atau Kandidat).
 *
 *   store   (PBI-27): dialog "Ajukan Pembatalan Kesepakatan" di detail kesepakatan Aktif (mockup 4.5.26)
 *   show    (PBI-28): halaman "Permintaan Pembatalan Kesepakatan" untuk pihak lain (mockup 4.5.27)
 *   respond (PBI-28): tombol "Kirim Tanggapan" (setujui | tolak dengan catatan)
 *
 * Controller yang sama dipakai di grup route UMKM (umkm.*) dan Kandidat (kandidat.*); prefiks route
 * ditentukan dari peran pengguna. Pengajuan oleh bukan pihak kesepakatan -> 404 (AgreementCancellationRequest).
 */
class AgreementCancellationController extends Controller
{
    public function __construct(private AgreementCancellationService $cancellations) {}

    public function store(AgreementCancellationRequest $request, Agreement $agreement): RedirectResponse
    {
        // Status (termasuk Draf) diperiksa di service agar setiap status mendapat pesan yang jelas (TC-PBI27-007).
        try {
            $this->cancellations->request($request->user(), $agreement, $request->reason());
        } catch (AgreementNotAllowedException $e) {
            return $this->toDetail($request, $agreement->refresh())->with('error', $e->getMessage());
        } catch (Throwable $e) {
            // DB::transaction sudah membatalkan semua perubahan: tidak ada pengajuan maupun notifikasi (TC-PBI27-018).
            report($e);

            return $this->toDetail($request, $agreement)->with('error', AgreementCancellationService::SAVE_FAILED_MESSAGE);
        }

        $counterpart = $this->cancellations->counterpartName($agreement, $request->user());

        return $this->toDetail($request, $agreement)
            ->with('success', "Pengajuan pembatalan berhasil dikirim dan menunggu tanggapan {$counterpart}.");
    }

    public function show(Request $request, Agreement $agreement): View|RedirectResponse
    {
        Gate::authorize('participate', $agreement);
        abort_if($agreement->status === AgreementStatus::Draft, 404);

        $agreement->load([
            'pendingCancellation.requester',
            'application.candidateProfile',
            'application.project.umkmProfile',
            'application.project.paymentTerms',
            'payments.paymentTerm',
        ]);

        if (! $this->cancellations->canRespond($request->user(), $agreement)) {
            return $this->toDetail($request, $agreement)
                ->with('warning', AgreementCancellationService::NOTHING_PENDING_MESSAGE);
        }

        $cancellation = $agreement->pendingCancellation;
        $project = $agreement->application->project;

        return view('kesepakatan.pembatalan', [
            'role' => $this->role($request),
            'agreement' => $agreement,
            'cancellation' => $cancellation,
            'project' => $project,
            'candidate' => $agreement->application->candidateProfile,
            'umkm' => $project->umkmProfile,
            'requesterName' => $this->cancellations->partyName($agreement, $cancellation->requester),
            'requesterIsUmkm' => $cancellation->requester->isUmkm(),
            'code' => AgreementPresenter::code($agreement),
            'terms' => AgreementPresenter::terms($project),
            'payments' => $agreement->payments,
            'deadline' => AgreementPresenter::deadline($agreement->deadline),
            'progress' => AgreementPresenter::latestProgress($agreement),
        ]);
    }

    public function respond(CancellationResponseRequest $request, Agreement $agreement): RedirectResponse
    {
        abort_if($agreement->status === AgreementStatus::Draft, 404);

        try {
            $request->approving()
                ? $this->cancellations->approve($request->user(), $agreement, $request->note())
                : $this->cancellations->reject($request->user(), $agreement, $request->note());
        } catch (AgreementNotAllowedException $e) {
            return $this->toDetail($request, $agreement)->with('error', $e->getMessage());
        }

        return $this->toDetail($request, $agreement)->with('success', $request->approving()
            ? 'Pembatalan disetujui. Kesepakatan kini berstatus Dibatalkan.'
            : 'Pembatalan ditolak. Kesepakatan tetap Aktif.');
    }

    private function role(Request $request): string
    {
        return $request->user()->isUmkm() ? 'umkm' : 'kandidat';
    }

    /**
     * Kembali ke halaman kesepakatan. Draf (UMKM) dan Menunggu Persetujuan (kandidat) langsung diarahkan ke
     * halaman akhirnya, karena halaman detail akan me-redirect lagi dan pesan flash hilang di redirect kedua.
     */
    private function toDetail(Request $request, Agreement $agreement): RedirectResponse
    {
        $role = $this->role($request);

        return match (true) {
            $role === 'umkm' && $agreement->status === AgreementStatus::Draft => redirect()->route('umkm.kesepakatan.edit', $agreement),
            $role === 'kandidat' && $agreement->status === AgreementStatus::Draft => redirect()->route('kandidat.kesepakatan.index'),
            $role === 'kandidat' && $agreement->status === AgreementStatus::Sent => redirect()->route('kandidat.kesepakatan.tanggapi', $agreement),
            default => redirect()->to(route($role.'.kesepakatan.show', $agreement).'#detail-kesepakatan'),
        };
    }
}
