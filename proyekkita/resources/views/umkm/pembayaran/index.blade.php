<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Termin - Kesepakatan #{{ $agreement->id }}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 24px; color: #111827; background: #f9fafb; }
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #e5e7eb; padding: 10px 12px; text-align: left; font-size: 14px; }
        th { background: #f3f4f6; }
        .field { margin-bottom: 14px; }
        label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 14px; }
        input, select { width: 100%; max-width: 420px; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; }
        button { background: #111827; color: #fff; border: 0; padding: 10px 16px; border-radius: 6px; cursor: pointer; font-weight: 600; }
        .alert-ok { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 12px; border-radius: 6px; margin-bottom: 16px; }
        .alert-err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px; border-radius: 6px; margin-bottom: 16px; }
        .err-text { color: #b91c1c; font-size: 13px; margin-top: 4px; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Pencatatan Pembayaran Termin — Kesepakatan #{{ $agreement->id }}</h2>
        <p>Proyek: <strong>{{ $agreement->application?->project?->title ?? '-' }}</strong> | Kandidat: <strong>{{ $agreement->application?->candidateProfile?->full_name ?? '-' }}</strong></p>
        <p><a href="{{ route('umkm.kesepakatan.show', $agreement) }}">Kembali ke Detail Kesepakatan</a></p>
    </div>

    @if (session('success'))
        <div class="alert-ok">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert-err">
            <strong>Periksa kembali isian formulir:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <h3>Daftar Termin & Status Pembayaran</h3>
        <table>
            <thead>
                <tr>
                    <th>Termin</th>
                    <th>Kondisi</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Tanggal Bayar</th>
                    <th>No. Referensi</th>
                    <th>Bukti Transfer</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($terms as $term)
                    @php $payment = $paymentsByTerm->get($term->id); @endphp
                    <tr>
                        <td>Termin {{ $term->term_number }}</td>
                        <td>{{ $term->condition }}</td>
                        <td>Rp {{ number_format((float) $term->amount, 0, ',', '.') }}</td>
                        <td>
                            @if ($payment?->status)
                                <span class="badge {{ $payment->status->badge() }}">{{ $payment->status->label() }}</span>
                            @else
                                <span class="badge grey">Belum Dibayar</span>
                            @endif

                            @if ($payment?->status?->value === 'reported' && $payment->candidate_note)
                                <div class="err-text"><b>Laporan kandidat:</b> {{ $payment->candidate_note }}</div>
                                <div class="err-text">Periksa transfer, lalu catat ulang pembayaran lewat formulir di bawah.</div>
                            @endif
                        </td>
                        <td>{{ $payment?->paid_at ? $payment->paid_at->format('d/m/Y') : '-' }}</td>
                        <td>{{ $payment?->reference_number ?? '-' }}</td>
                        <td>
                            @if ($payment?->proof_file)
                                <a href="{{ asset('storage/' . $payment->proof_file) }}" target="_blank" rel="noopener">Lihat Bukti</a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">Belum ada termin pembayaran pada proyek ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3>Catat Pembayaran Termin</h3>
        <form action="{{ route('umkm.kesepakatan.pembayaran.store', $agreement) }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="field">
                <label for="payment_term_id">Pilih Termin</label>
                <select id="payment_term_id" name="payment_term_id" required>
                    <option value="">-- Pilih Termin --</option>
                    @foreach ($terms as $term)
                        <option value="{{ $term->id }}" @selected((string) old('payment_term_id') === (string) $term->id)>
                            Termin {{ $term->term_number }} — Rp {{ number_format((float) $term->amount, 0, ',', '.') }} ({{ $term->condition }})
                        </option>
                    @endforeach
                </select>
                @error('payment_term_id') <div class="err-text">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="paid_at">Tanggal Transfer</label>
                <input type="date" id="paid_at" name="paid_at" value="{{ old('paid_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                @error('paid_at') <div class="err-text">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="reference_number">Nomor Referensi / Catatan Transfer (Opsional)</label>
                <input type="text" id="reference_number" name="reference_number" maxlength="100" value="{{ old('reference_number') }}" placeholder="Contoh: TRF-BCA-982716">
                @error('reference_number') <div class="err-text">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="proof_file">Bukti Transfer (JPG, JPEG, PNG, PDF — maks. 2 MB)</label>
                <input type="file" id="proof_file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf,application/pdf,image/*" required>
                @error('proof_file') <div class="err-text">{{ $message }}</div> @enderror
            </div>

            <button type="submit">Simpan Pembayaran Termin</button>
        </form>
    </div>
</body>
</html>