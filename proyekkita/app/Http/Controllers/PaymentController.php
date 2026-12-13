<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Models\Agreement;
use App\Models\PaymentTerm;
use App\Services\PaymentRecordingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentRecordingService $paymentRecordingService
    ) {}

    public function index(Request $request, Agreement $agreement): View
    {
        $agreement->load(['application.project.umkmProfile', 'application.project.paymentTerms', 'application.candidateProfile.user', 'payments.paymentTerm']);

        $pemilikId = $agreement->application?->project?->umkmProfile?->user_id;
        abort_unless($pemilikId !== null && (int) $pemilikId === (int) $request->user()->id, 403);

        $terms = $agreement->application?->project?->paymentTerms?->sortBy('term_number')->values() ?? collect();
        $paymentsByTerm = $agreement->payments->keyBy('payment_term_id');

        return view('umkm.pembayaran.index', [
            'agreement' => $agreement,
            'terms' => $terms,
            'paymentsByTerm' => $paymentsByTerm,
        ]);
    }

    public function store(StorePaymentRequest $request, Agreement $agreement): RedirectResponse
    {
        $agreement->load('application.project');
        $paymentTerm = PaymentTerm::query()->findOrFail($request->integer('payment_term_id'));

        try {
            $this->paymentRecordingService->recordTermPayment(
                agreement: $agreement,
                paymentTerm: $paymentTerm,
                data: $request->validated(),
                proofFile: $request->file('proof_file')
            );
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['payment_term_id' => $e->getMessage()]);
        }

        return redirect()
            ->action([self::class, 'index'], $agreement)
            ->with('success', "Pembayaran Termin {$paymentTerm->term_number} beserta bukti transfer berhasil dicatat.");
    }
}