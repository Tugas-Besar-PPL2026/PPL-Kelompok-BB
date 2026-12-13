<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Models\Agreement;
use App\Models\PaymentTerm;
use App\Services\PaymentRecordingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentRecordingService $paymentRecordingService
    ) {}

    public function index(Agreement $agreement): View
    {
        $agreement->load(['application.project.paymentTerms', 'application.candidate', 'payments.paymentTerm']);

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

            return redirect()
                ->route('kesepakatan.pembayaran.index', $agreement)
                ->with('success', "Pembayaran Termin {$paymentTerm->term_number} beserta bukti transfer berhasil dicatat.");
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['payment_term_id' => $e->getMessage()]);
        }
    }
}