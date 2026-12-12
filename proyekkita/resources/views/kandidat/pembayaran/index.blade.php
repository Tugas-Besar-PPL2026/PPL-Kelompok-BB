@extends('layouts.app')
@section('title', 'Pembayaran')

@use('App\Support\AgreementPresenter')
@use('App\Support\SelectionPresenter')

@push('styles')
<style>
    .pb-tbl{width:100%;border-collapse:collapse;font-size:13.5px;margin-top:12px}
    .pb-tbl th{text-align:left;font-size:11.5px;text-transform:uppercase;color:var(--mut);background:var(--grey);padding:9px 12px}
    .pb-tbl td{padding:12px;border-bottom:1px solid var(--line);vertical-align:middle}
    .pb-scroll{overflow-x:auto}
    .pb-detail{max-width:560px;margin-top:18px}
    .pb-kv{display:grid;grid-template-columns:160px 1fr;gap:10px;margin:16px 0;font-size:14px}
    .pb-kv dt{color:var(--mut)}
    .pb-kv dd{margin:0;font-weight:600}
    .pb-file{display:flex;align-items:center;gap:12px;border:1px solid var(--line);border-radius:10px;padding:12px}
    .pb-file .n{flex:1;font-weight:600;font-size:13.5px}
</style>
@endpush

@section('content')
    <div class="ph">
        <div>
            <h1>Pembayaran</h1>
            <p>Lihat catatan dan bukti pembayaran dari UMKM, lalu konfirmasi penerimaannya.</p>
        </div>
    </div>

    <div class="grid g4">
        @foreach (['confirmed' => 'Dikonfirmasi diterima', 'paid' => 'Perlu konfirmasi', 'reported' => 'Dilaporkan belum diterima', 'pending' => 'Belum dibayar', 'cancelled' => 'Dibatalkan'] as $key => $label)
            <div class="stat" dusk="ringkasan-{{ $key }}">
                <div class="l">{{ $label }}</div>
                <div class="v">{{ AgreementPresenter::rupiah($summary[$key]['total']) }}</div>
                <div class="s">{{ $summary[$key]['count'] ? $summary[$key]['count'].' termin' : '–' }}</div>
            </div>
        @endforeach
    </div>

    <section class="card mt20" dusk="riwayat-pembayaran">
        <h3>Riwayat Pembayaran</h3>
        @if ($rows->isEmpty())
            <div class="empty" dusk="kosong">
                <i data-lucide="wallet" class="ic" width="32" height="32"></i>
                <div class="b mt8">Belum ada pembayaran</div>
                <div class="sub mt8">Termin pembayaran muncul setelah kesepakatan Anda aktif.</div>
            </div>
        @else
            <div class="pb-scroll">
                <table class="pb-tbl">
                    <thead>
                        <tr><th>Kesepakatan</th><th>Termin</th><th>Nominal</th><th>Tanggal</th><th>No. Referensi</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr dusk="baris-{{ $row['agreement']->id }}-{{ $row['term']->term_number }}">
                                <td>
                                    <b>{{ $row['agreement']->application->project->title }}</b>
                                    <div class="sub">{{ $row['agreement']->application->project->umkmProfile?->business_name }}</div>
                                </td>
                                <td>Termin {{ $row['term']->term_number }}</td>
                                <td><b>{{ AgreementPresenter::rupiah($row['amount']) }}</b></td>
                                <td>{{ $row['payment']?->paid_at ? SelectionPresenter::date($row['payment']->paid_at) : '–' }}</td>
                                <td>{{ $row['payment']?->reference_number ?? '–' }}</td>
                                <td><span class="bd {{ $row['status']->badge() }}">{{ $row['status']->label() }}</span></td>
                                <td>
                                    @if ($row['payment'])
                                        <a class="btn ob sm" dusk="tinjau-{{ $row['payment']->id }}" href="{{ route('kandidat.pembayaran.index', ['tinjau' => $row['payment']->id]) }}#detail">{{ $row['status']->value === 'paid' ? 'Tinjau' : 'Lihat' }}</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($selected && $selected['payment'])
        @php($payment = $selected['payment'])
        <section class="card pb-detail" id="detail" dusk="detail-pembayaran">
            <h3>Termin {{ $selected['term']->term_number }} · {{ $selected['agreement']->application->project->title }}</h3>
            <div class="sub mt8">{{ $selected['agreement']->application->project->umkmProfile?->business_name }}</div>
            <div class="mt8"><span class="bd {{ $selected['status']->badge() }}">{{ $selected['status']->label() }}</span></div>

            <dl class="pb-kv">
                <dt>Nominal</dt><dd>{{ AgreementPresenter::rupiah($selected['amount']) }}</dd>
                <dt>Tanggal pembayaran</dt><dd>{{ $payment->paid_at ? SelectionPresenter::date($payment->paid_at) : '–' }}</dd>
                <dt>Nomor referensi</dt><dd>{{ $payment->reference_number ?? '–' }}</dd>
                <dt>Kondisi termin</dt><dd>{{ $selected['term']->condition }}</dd>
            </dl>

            @if ($payment->proof_file)
                <div class="pb-file">
                    <i data-lucide="file-image" class="ic" width="22" height="22"></i>
                    <div class="n">Bukti transfer ({{ strtoupper(pathinfo($payment->proof_file, PATHINFO_EXTENSION)) }})<div class="sub">diunggah UMKM</div></div>
                    <a href="{{ route('kandidat.pembayaran.bukti', $payment) }}" target="_blank" rel="noopener" title="Lihat bukti" aria-label="Lihat bukti" dusk="lihat-bukti"><i data-lucide="eye" class="ic" width="19" height="19"></i></a>
                    <a href="{{ route('kandidat.pembayaran.bukti', ['payment' => $payment, 'unduh' => 1]) }}" title="Unduh bukti" aria-label="Unduh bukti" dusk="unduh-bukti"><i data-lucide="download" class="ic" width="19" height="19"></i></a>
                </div>
            @else
                <div class="sub">Bukti transfer belum tersedia.</div>
            @endif

            @if ($payment->candidate_note)
                <div class="sub mt12" dusk="catatan-laporan"><b>Catatan laporan Anda:</b> {{ $payment->candidate_note }}</div>
            @endif

            @if ($selected['status']->value === 'reported')
                <div class="sub mt12" dusk="info-dilaporkan">Laporan Anda sudah dikirim ke UMKM. Menunggu UMKM memeriksa dan mencatat ulang pembayaran.</div>
            @endif

            @if ($selected['status']->value === 'paid')
                <form method="POST" action="{{ route('kandidat.pembayaran.konfirmasi', $payment) }}" class="mt16">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn g" dusk="tombol-konfirmasi">
                        <i data-lucide="circle-check" class="ic" width="17" height="17"></i>Konfirmasi Sudah Diterima
                    </button>
                </form>
                <div class="sub mt12">Periksa mutasi rekening Anda sebelum mengonfirmasi.</div>

                <form method="POST" action="{{ route('kandidat.pembayaran.laporkan', $payment) }}" class="mt16" novalidate dusk="form-laporan">
                    @csrf
                    @method('PATCH')
                    <label for="candidate_note"><b>Dana belum masuk?</b> Tulis catatan laporan Anda.</label>
                    <textarea id="candidate_note" name="candidate_note" rows="3" maxlength="500" class="mt8" style="width:100%" dusk="catatan-laporan-input">{{ old('candidate_note') }}</textarea>
                    @error('candidate_note')
                        <div class="sub mt8" style="color:var(--bad,#c0392b)" dusk="error-catatan">{{ $message }}</div>
                    @enderror
                    <button type="submit" class="btn ob mt8" dusk="tombol-laporkan">Kirim Laporan</button>
                </form>
            @endif
        </section>
    @endif
@endsection