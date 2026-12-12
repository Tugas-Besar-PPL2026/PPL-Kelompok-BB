<?php

namespace App\Http\Controllers;

use App\Enums\AgreementStatus;
use App\Enums\CancellationStatus;
use App\Exceptions\AgreementNotAllowedException;
use App\Http\Requests\AgreementCancellationRequest;
use App\Http\Requests\CancellationResponseRequest;
use App\Models\Agreement;
use App\Models\AgreementCancellation;
use App\Services\AgreementCancellationService;
use App\Support\AgreementPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    /**
     * Halaman Permintaan Pembatalan untuk satu pengajuan. Bukan pihak kesepakatan, atau pengajuan bukan milik
     * kesepakatan ini -> 404 (TC-PBI28-011). Form tanggapan hanya tampil bagi pihak lain selama pengajuan masih
     * menunggu; selain itu halaman tampil baca saja (keputusan, catatan, waktu tanggapan) (TC-PBI28-006).
     */
    public function show(Request $request, Agreement $agreement, AgreementCancellation $cancellation): View
    {
        $this->ensureBelongs($request, $agreement, $cancellation);

        $agreement->load([
            'pendingCancellation',
            'application.candidateProfile',
            'application.project.umkmProfile',
            'application.project.paymentTerms',
            'payments.paymentTerm',
        ]);
        $cancellation->load('requester');

        $canRespond = $cancellation->status === CancellationStatus::Pending
            && $this->cancellations->canRespond($request->user(), $agreement);
        $project = $agreement->application->project;

        return view('kesepakatan.pembatalan', [
            'role' => $this->role($request),
            'canRespond' => $canRespond,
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

    /**
     * "Kirim Tanggapan". Setelah disimpan (atau ditolak karena sudah ditanggapi), kembali ke halaman pengajuan
     * yang kini tampil baca saja beserta pesannya.
     */
    public function respond(CancellationResponseRequest $request, Agreement $agreement, AgreementCancellation $cancellation): RedirectResponse
    {
        $this->ensureBelongs($request, $agreement, $cancellation);
        $back = redirect()->route($this->role($request).'.kesepakatan.pembatalan.show', [$agreement, $cancellation]);

        try {
            $request->approving()
                ? $this->cancellations->approve($request->user(), $agreement, $request->note(), $cancellation)
                : $this->cancellations->reject($request->user(), $agreement, $request->note(), $cancellation);
        } catch (AgreementNotAllowedException $e) {
            return $back->with('error', $e->getMessage());
        }

        return $back->with('success', $request->approving()
            ? AgreementCancellationService::APPROVED_MESSAGE
            : AgreementCancellationService::REJECTED_RESPONSE_MESSAGE);
    }

    /** Pengguna harus pihak kesepakatan dan pengajuan harus milik kesepakatan ini; selain itu 404. */
    private function ensureBelongs(Request $request, Agreement $agreement, AgreementCancellation $cancellation): void
    {
        abort_unless($request->user()?->can('participate', $agreement), 404);
        abort_if($agreement->status === AgreementStatus::Draft, 404);
        abort_unless((int) $cancellation->agreement_id === (int) $agreement->id, 404);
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
