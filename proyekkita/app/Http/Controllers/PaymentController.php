<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Models\Agreement;
use App\Models\PaymentTerm;
use App\Services\PaymentRecordingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentRecordingService $paymentRecordingService
    ) {}

    /** Menu sidebar "Pembayaran": buka kesepakatan aktif terbaru milik UMKM. */
    public function menu(): RedirectResponse
    {
        $agreement = Agreement::query()
            ->whereIn('status', ['active', 'completed'])
            ->whereHas('application.project.umkmProfile', fn ($q) => $q->where('user_id', auth()->id()))
            ->orderByRaw("status = 'active' desc")
            ->latest('id')
            ->first();

        return $agreement
            ? redirect()->route('umkm.kesepakatan.pembayaran.index', $agreement)
            : redirect()->route('umkm.kesepakatan.index');
    }

    public function index(Agreement $agreement): View
    {
        // Hanya UMKM pemilik proyek yang boleh membuka halaman ini (AgreementPolicy::manage).
        Gate::authorize('manage', $agreement);

        $agreement->load([
            'application.project.umkmProfile',
            'application.project.paymentTerms',
            'application.candidateProfile.user',
            'payments.paymentTerm',
        ]);

        return view('umkm.pembayaran.index', [
            'agreement' => $agreement,
            'terms' => $agreement->application->project->paymentTerms->sortBy('term_number')->values(),
            'paymentsByTerm' => $agreement->payments->keyBy('payment_term_id'),
        ]);
    }

    public function store(StorePaymentRequest $request, Agreement $agreement): RedirectResponse
    {
        Gate::authorize('manage', $agreement);

        $agreement->load('application.project');
        $paymentTerm = PaymentTerm::query()->findOrFail($request->integer('payment_term_id'));

        try {
            $this->paymentRecordingService->recordTermPayment(
                agreement: $agreement,
                paymentTerm: $paymentTerm,
                data: $request->validated(),
                proofFile: $request->file('proof_file')
            );

            return redirect()
                ->route('umkm.kesepakatan.pembayaran.index', $agreement)
                ->with('success', "Pembayaran Termin {$paymentTerm->term_number} beserta bukti transfer berhasil dicatat.");
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['payment_term_id' => $e->getMessage()]);
        }
    }
}