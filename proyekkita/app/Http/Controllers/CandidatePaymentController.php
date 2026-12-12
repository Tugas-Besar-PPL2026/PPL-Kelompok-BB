<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentConfirmationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** [PBI-35 / FR-16] Halaman Pembayaran milik kandidat. */
class CandidatePaymentController extends Controller
{
    public function __construct(private readonly PaymentConfirmationService $payments) {}

    public function index(Request $request): View
    {
        $rows = $this->payments->rows($request->user());

        // ?tinjau={id} memilih baris; tanpa itu, buka yang pertama menunggu konfirmasi.
        $selected = $request->filled('tinjau')
            ? $rows->first(fn (array $row) => (string) $row['payment']?->id === $request->query('tinjau'))
            : $rows->first(fn (array $row) => $row['status']->value === 'paid');

        return view('kandidat.pembayaran.index', [
            'rows' => $rows,
            'summary' => $this->payments->summary($rows),
            'selected' => $selected,
        ]);
    }

    public function confirm(Payment $payment): RedirectResponse
    {
        Gate::authorize('respond', $payment->agreement);

        try {
            $agreement = $this->payments->confirm($payment);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('kandidat.pembayaran.index')->with('error', $e->getMessage());
        }

        $message = 'Penerimaan pembayaran berhasil dikonfirmasi.';
        if ($agreement->status->value === 'completed') {
            $message .= ' Seluruh termin lunas, kesepakatan kini berstatus Selesai.';
        }

        return redirect()->route('kandidat.pembayaran.index', ['tinjau' => $payment->id])->with('success', $message);
    }

    /** [PBI-36] Kandidat melaporkan pembayaran yang belum diterima, wajib disertai catatan. */
    public function report(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('respond', $payment->agreement);

        $data = $request->validate([
            'candidate_note' => ['required', 'string', 'max:500'],
        ], [
            'candidate_note.required' => 'Catatan laporan wajib diisi.',
            'candidate_note.max' => 'Catatan laporan maksimal :max karakter.',
        ]);

        try {
            $this->payments->report($payment, $data['candidate_note']);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('kandidat.pembayaran.index')->with('error', $e->getMessage());
        }

        return redirect()
            ->route('kandidat.pembayaran.index', ['tinjau' => $payment->id])
            ->with('success', 'Laporan berhasil dikirim. UMKM akan diberi tahu.');
    }

    /** Bukti transfer: tampil di browser, atau diunduh dengan ?unduh=1. */
    public function proof(Request $request, Payment $payment): StreamedResponse
    {
        Gate::authorize('respond', $payment->agreement);

        $disk = Storage::disk('public');
        abort_unless($payment->proof_file && $disk->exists($payment->proof_file), 404, 'Bukti transfer tidak ditemukan.');

        $name = 'bukti-transfer-'.$payment->id.'.'.pathinfo($payment->proof_file, PATHINFO_EXTENSION);

        return $request->boolean('unduh')
            ? $disk->download($payment->proof_file, $name)
            : $disk->response($payment->proof_file, $name);
    }
}