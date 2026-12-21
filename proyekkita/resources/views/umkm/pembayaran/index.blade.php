@extends('layouts.app')

@section('title', 'Pencatatan Pembayaran')

@php
    use App\Enums\PaymentStatus;

    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');

    $statusOf = fn ($t) => $paymentsByTerm->get($t->id)?->status;

    $confirmed = $terms->filter(
        fn ($t) => $statusOf($t) === PaymentStatus::Confirmed
    );

    $waiting = $terms->filter(
        fn ($t) => $statusOf($t) === PaymentStatus::Paid
    );

    $unpaid = $terms->reject(
        fn ($t) => in_array(
            $statusOf($t),
            [PaymentStatus::Paid, PaymentStatus::Confirmed],
            true
        )
    );

    $cards = [
        'Total kompensasi' => $terms,
        'Dikonfirmasi diterima' => $confirmed,
        'Menunggu konfirmasi' => $waiting,
        'Belum dibayar' => $unpaid,
    ];

    $selected = (string) old(
        'payment_term_id',
        request('termin')
    );

    $kandidat = $agreement->application?->candidateProfile?->user?->name ?? '-';
@endphp

@push('styles')
<style>
    .pb-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 16px;
    }

    .pb-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
    }

    .pb-stats strong {
        display: block;
        font-size: 22px;
        margin: 6px 0;
    }

    .pb-muted {
        color: #6b7280;
        font-size: 13px;
    }

    .pb-cols {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
        gap: 16px;
        align-items: start;
    }

    @media (max-width: 1000px) {
        .pb-cols {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    .pb-scroll {
        overflow-x: auto;
    }

    .pb-card table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }

    .pb-card th,
    .pb-card td {
        border-bottom: 1px solid #e5e7eb;
        padding: 10px;
        text-align: left;
        word-break: break-word;
    }

    .pb-card th {
        background: #f3f4f6;
    }

    .pb-card th,
    .pb-card td:not(:nth-child(2)):not(:nth-child(6)) {
        white-space: nowrap;
    }

    .pb-card td:nth-child(6) {
        overflow-wrap: anywhere;
    }

    .pb-card label {
        display: block;
        font-weight: 600;
        margin: 14px 0 6px;
        font-size: 14px;
    }

    .pb-card input,
    .pb-card select {
        width: 100%;
        box-sizing: border-box;
        padding: 9px 10px;
        border: 1px solid #d1d5db;
        border-radius: 6px;
    }

    .pb-card input[readonly] {
        background: #f3f4f6;
    }

    .pb-btn {
        display: inline-block;
        background: #2563eb;
        color: #fff;
        border: 0;
        padding: 9px 14px;
        border-radius: 6px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
    }

    .pb-info {
        background: #eff6ff;
        color: #1e40af;
        padding: 12px;
        border-radius: 6px;
        margin: 14px 0;
        font-size: 14px;
    }

    .pb-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
        padding: 12px;
        border-radius: 6px;
        margin-bottom: 16px;
    }

    .pb-error ul {
        margin-bottom: 0;
    }

    .pb-field-error {
        color: #b91c1c;
        font-size: 13px;
        margin-top: 4px;
    }
</style>
@endpush

@section('content')

    <h1>Pencatatan Pembayaran Termin</h1>

    <p class="pb-muted">
        Kesepakatan #{{ $agreement->id }}
        &middot;
        {{ $agreement->application?->project?->title ?? '-' }}
        &middot;
        {{ $kandidat }}
        &middot;
        <a href="{{ route('umkm.kesepakatan.show', $agreement) }}">
            Kembali ke Detail Kesepakatan
        </a>
    </p>

    {{-- Pesan validasi --}}
    @if ($errors->any())
        <div class="pb-error">
            <strong>Periksa kembali isian formulir:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Statistik pembayaran --}}
    <div class="pb-stats">
        @foreach ($cards as $label => $items)
            <div class="pb-card">
                <span class="pb-muted">{{ $label }}</span>

                <strong>{{ $rp($items->sum('amount')) }}</strong>

                <span class="pb-muted">
                    {{ $label === 'Total kompensasi'
                        ? $items->count() . ' termin'
                        : ($items->map(fn ($t) => 'Termin ' . $t->term_number)->join(', ') ?: '-')
                    }}
                </span>
            </div>
        @endforeach
    </div>

    {{-- Daftar termin --}}
    <div class="pb-card pb-scroll">
        <h3>Daftar Termin &amp; Status Pembayaran</h3>

        <table>
            <thead>
                <tr>
                    <th>Termin</th>
                    <th>Kondisi</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th>No. Referensi</th>
                    <th>Bukti</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($terms as $term)
                    @php
                        $payment = $paymentsByTerm->get($term->id);
                    @endphp

                    <tr>
                        <td>Termin {{ $term->term_number }}</td>

                        <td>{{ $term->condition }}</td>

                        <td>{{ $rp($term->amount) }}</td>

                        <td>
                            @if ($payment?->status)
                                <span class="bd {{ $payment->status->badge() }}">
                                    {{ $payment->status->label() }}
                                </span>
                            @else
                                <span class="bd grey">Belum Dibayar</span>
                            @endif

                            @if ($payment?->status?->value === 'reported' && $payment->candidate_note)
                                <div class="err-text">
                                    <b>Laporan kandidat:</b> {{ $payment->candidate_note }}
                                </div>
                                <div class="err-text">
                                    Periksa transfer, lalu catat ulang pembayaran lewat formulir di bawah.
                                </div>
                            @endif
                        </td>

                        <td>
                            {{ $payment?->paid_at?->format('d/m/Y') ?? '-' }}
                        </td>

                        <td>
                            {{ $payment?->reference_number ?? '-' }}
                        </td>

                        <td>
                            @if ($payment?->proof_file)
                                <a
                                    href="{{ asset('storage/' . $payment->proof_file) }}"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    Lihat Bukti
                                </a>
                            @elseif ($agreement->isActive() && $unpaid->contains('id', $term->id))
                                <a
                                    class="pb-btn"
                                    href="?termin={{ $term->id }}#form"
                                >
                                    + Catat
                                </a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            Belum ada termin pembayaran pada proyek ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Form dan riwayat pembayaran --}}
    <div class="pb-cols">

        <div class="pb-card" id="form">
            <h3>Catat Pembayaran Termin</h3>

            @if (!$agreement->isActive())
                <p class="pb-muted">
                    Pencatatan pembayaran hanya tersedia untuk kesepakatan aktif.
                </p>
            @elseif ($unpaid->isEmpty())
                <p class="pb-muted">
                    Semua termin sudah dicatat.
                </p>
            @else

                <form
                    action="{{ route('umkm.kesepakatan.pembayaran.store', $agreement) }}"
                    method="POST"
                    enctype="multipart/form-data"
                    novalidate
                >
                    @csrf

                    <label for="payment_term_id">Pilih Termin</label>

                    <select
                        id="payment_term_id"
                        name="payment_term_id"
                        required
                    >
                        <option value="">-- Pilih Termin --</option>

                        @foreach ($unpaid as $term)
                            <option
                                value="{{ $term->id }}"
                                data-nominal="{{ $rp($term->amount) }}"
                                @selected($selected === (string) $term->id)
                            >
                                Termin {{ $term->term_number }}
                                &mdash;
                                {{ $term->condition }}
                            </option>
                        @endforeach
                    </select>

                    @error('payment_term_id')
                        <div class="pb-field-error">{{ $message }}</div>
                    @enderror

                    <label for="nominal">Nominal</label>

                    <input
                        type="text"
                        id="nominal"
                        readonly
                    >

                    <label for="paid_at">Tanggal Pembayaran *</label>

                    <input
                        type="date"
                        id="paid_at"
                        name="paid_at"
                        value="{{ old('paid_at', now()->toDateString()) }}"
                        max="{{ now()->toDateString() }}"
                        required
                    >

                    @error('paid_at')
                        <div class="pb-field-error">{{ $message }}</div>
                    @enderror

                    <label for="reference_number">
                        Nomor Referensi Transaksi
                    </label>

                    <input
                        type="text"
                        id="reference_number"
                        name="reference_number"
                        value="{{ old('reference_number') }}"
                    >

                    @error('reference_number')
                        <div class="pb-field-error">{{ $message }}</div>
                    @enderror

                    <div class="pb-muted">
                        Kosongkan jika pembayaran dilakukan tunai.
                    </div>

                    <label for="proof_file">Bukti Pembayaran *</label>

                    <input
                        type="file"
                        id="proof_file"
                        name="proof_file"
                        accept=".jpg,.jpeg,.png,.pdf"
                        required
                    >

                    @error('proof_file')
                        <div class="pb-field-error">{{ $message }}</div>
                    @enderror

                    <div class="pb-muted">
                        JPG, PNG, atau PDF, maksimal 5 MB.
                    </div>

                    <div class="pb-info">
                        Pembayaran dilakukan di luar aplikasi.
                        Di sini Anda hanya mencatatnya agar {{ $kandidat }}
                        dapat mengonfirmasi.
                    </div>

                    <button type="submit" class="pb-btn">
                        Simpan Pembayaran Termin
                    </button>

                </form>
            @endif
        </div>

        {{-- Riwayat pembayaran --}}
        <div class="pb-card">
            <h3>Riwayat Pembayaran</h3>

            @forelse ($agreement->payments->sortByDesc('paid_at') as $payment)
                <p>
                    <strong>
                        Termin {{ $payment->paymentTerm?->term_number }}
                        &middot;
                        {{ $rp($payment->amount) }}
                    </strong>

                    <br>

                    <span class="pb-muted">
                        {{ $payment->status?->label() }}
                        &middot;
                        {{ $payment->paid_at?->format('d/m/Y') }}
                    </span>
                </p>
            @empty
                <p class="pb-muted">
                    Belum ada riwayat pembayaran.
                </p>
            @endforelse
        </div>

    </div>

@endsection

@push('scripts')
<script>
    const pilihan = document.getElementById('payment_term_id');
    const nominal = document.getElementById('nominal');

    const isiNominal = () => {
        if (!pilihan || !nominal) return;

        nominal.value =
            pilihan.selectedOptions[0]?.dataset.nominal ?? '';
    };

    pilihan?.addEventListener('change', isiNominal);

    if (pilihan) {
        isiNominal();
    }
</script>
@endpush