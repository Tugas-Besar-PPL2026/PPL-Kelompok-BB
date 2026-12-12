{{--
    [PBI-28 / FR-12] Permintaan Pembatalan Kesepakatan (UMKM atau Kandidat), mockup 4.5.27.
    Data dari AgreementCancellationController@show. Hanya untuk pihak LAIN dari pengaju, selama permintaan
    masih menunggu tanggapan dan kesepakatan masih Aktif.

    Variabel: $role, $canRespond, $agreement, $cancellation, $project, $candidate, $umkm, $requesterName, $requesterIsUmkm,
              $code, $terms, $payments, $deadline, $progress
    Form mengirim `decision` (approved|rejected) dan `catatan` ke route {role}.kesepakatan.pembatalan.respond.
    Tidak ada pilihan yang dipilih otomatis, sehingga pengguna harus memilih sendiri.
    Bila pengajuan sudah ditanggapi (atau pengguna adalah pengajunya), halaman tampil baca saja (TC-PBI28-006).
--}}
@extends('layouts.app')
@section('title', 'Permintaan Pembatalan Kesepakatan')

@use('App\Enums\CancellationStatus')
@use('App\Enums\PaymentStatus')
@use('App\Support\AgreementPresenter')
@use('App\Support\SelectionPresenter')
@include('kesepakatan._gaya-pembatalan-progres')

@php
    $choice = old('decision');
    $requesterLabel = $requesterIsUmkm ? 'UMKM' : 'Kandidat';
    $paymentsByTerm = $payments->keyBy('payment_term_id');
@endphp

@section('content')
    <div class="crumb">
        <a href="{{ route($role.'.kesepakatan.index') }}">Kesepakatan &amp; Progres</a>
        <i data-lucide="chevron-right" class="ic" width="14" height="14"></i>
        <a href="{{ route($role.'.kesepakatan.show', $agreement) }}">{{ $code }}</a>
        <i data-lucide="chevron-right" class="ic" width="14" height="14"></i>
        <span>Pembatalan</span>
    </div>
    <div class="ph">
        <div>
            <h1>Permintaan Pembatalan Kesepakatan</h1>
            <p>Pembatalan hanya berlaku jika Anda menyetujuinya.</p>
        </div>
    </div>

    <div class="grid g21 gtop" dusk="halaman-pembatalan">
        {{-- Permintaan dari pihak lain --}}
        <section class="card" dusk="isi-permintaan-pembatalan">
            <div class="ch"><i data-lucide="circle-x" class="ic" width="20" height="20"></i><h3>Permintaan Pembatalan dari {{ $requesterLabel }}</h3></div>

            <div class="pp-head">
                <div class="row">
                    <div class="av">{{ SelectionPresenter::initials($requesterName) }}</div>
                    <div>
                        <div class="b" dusk="nama-pengaju">{{ $requesterName }}</div>
                        <div class="sub" dusk="tanggal-pengajuan">Diajukan {{ SelectionPresenter::dateTime($cancellation->created_at) }}</div>
                    </div>
                </div>
                <span class="bd {{ $cancellation->status->badge() }}" dusk="status-pembatalan">
                    <i data-lucide="{{ $cancellation->status === CancellationStatus::Pending ? 'clock' : 'check' }}" class="ic" width="13" height="13"></i>{{ $cancellation->status->label() }}
                </span>
            </div>

            <div class="pp-box mt16">
                <div class="l">Alasan pembatalan</div>
                <div class="pp-note" dusk="alasan-pembatalan">{{ $cancellation->reason }}</div>
            </div>

            <div class="ks-h mt16"><b>Dampak jika Anda menyetujui</b></div>
            <ul class="pp-impact" dusk="dampak-pembatalan">
                <li><i data-lucide="file-x" class="ic" width="16" height="16"></i>Status kesepakatan {{ $code }} berubah menjadi Dibatalkan.</li>
                @foreach ($terms['rows'] as $i => $row)
                    @php
                        $termId = $project->paymentTerms[$i]->id ?? null;
                        $payment = $termId ? $paymentsByTerm->get($termId) : null;
                        $settled = $payment && in_array($payment->status, [PaymentStatus::Paid, PaymentStatus::Confirmed, PaymentStatus::Reported], true);
                    @endphp
                    <li>
                        @if ($settled)
                            <i data-lucide="circle-check" class="ic" width="16" height="16" style="color:var(--ok)"></i>
                            Termin {{ $row['no'] }} ({{ $row['amount'] }}) yang sudah tercatat ({{ mb_strtolower($payment->status->label()) }}) tetap tersimpan.
                        @else
                            <i data-lucide="ban" class="ic" width="16" height="16" style="color:var(--bad)"></i>
                            Termin {{ $row['no'] }} ({{ $row['amount'] }}) yang belum dibayar ditandai Dibatalkan.
                        @endif
                    </li>
                @endforeach
                <li><i data-lucide="users" class="ic" width="16" height="16"></i>Kuota proyek kembali tersedia satu kandidat.</li>
                <li><i data-lucide="archive" class="ic" width="16" height="16"></i>Riwayat progres dan penyerahan hasil tetap tersimpan.</li>
            </ul>
        </section>

        <div class="ks-stack">
            {{-- Tanggapan --}}
            <section class="card" dusk="panel-tanggapan-pembatalan">
                <div class="ch"><i data-lucide="reply" class="ic" width="20" height="20"></i><h3>{{ $canRespond ? 'Tanggapan Anda' : 'Tanggapan' }}</h3></div>

                @if (! $canRespond)
                    {{-- Baca saja: pengajuan sudah ditanggapi, atau menunggu tanggapan pihak lain. --}}
                    <dl class="pp-kv" dusk="tanggapan-baca-saja">
                        <dt>Keputusan</dt>
                        <dd><span class="bd {{ $cancellation->status->badge() }}" dusk="keputusan-tanggapan">{{ $cancellation->status->label() }}</span></dd>
                        @if ($cancellation->status !== CancellationStatus::Pending)
                            <dt>Catatan</dt>
                            <dd dusk="catatan-tanggapan">{{ filled($cancellation->response_note) ? $cancellation->response_note : '-' }}</dd>
                            <dt>Waktu tanggapan</dt>
                            <dd dusk="waktu-tanggapan">{{ $cancellation->responded_at ? SelectionPresenter::dateTime($cancellation->responded_at) : '-' }}</dd>
                        @endif
                    </dl>
                    <div class="mt16">
                        <a href="{{ route($role.'.kesepakatan.show', $agreement) }}" class="btn o" dusk="kembali-ke-kesepakatan">
                            <i data-lucide="arrow-left" class="ic" width="16" height="16"></i>Kembali ke Kesepakatan
                        </a>
                    </div>
                @else
                <form method="POST" action="{{ route($role.'.kesepakatan.pembatalan.respond', [$agreement, $cancellation]) }}" class="form" novalidate dusk="form-tanggapan-pembatalan" data-tanggapan-pembatalan>
                    @csrf

                    <div class="opts" role="radiogroup" aria-label="Tanggapan pembatalan">
                        <label class="opt" dusk="opsi-setujui-pembatalan">
                            <input type="radio" name="decision" value="approved" @checked($choice === 'approved')>
                            <span class="rd"></span>
                            <span><b>Setujui pembatalan</b><span class="d">Kesepakatan dibatalkan.</span></span>
                        </label>
                        <label class="opt" dusk="opsi-tolak-pembatalan">
                            <input type="radio" name="decision" value="rejected" @checked($choice === 'rejected')>
                            <span class="rd"></span>
                            <span><b>Tolak pembatalan</b><span class="d">Kesepakatan tetap aktif.</span></span>
                        </label>
                    </div>
                    @error('decision') <div class="hint err" dusk="galat-keputusan">{{ $message }}</div> @enderror

                    <div class="fl">
                        <label for="catatan">Catatan tanggapan</label>
                        <div class="in ta @error('catatan') err @enderror">
                            <textarea id="catatan" name="catatan" rows="3" maxlength="1000" dusk="input-catatan-tanggapan" placeholder="Tulis catatan untuk {{ $requesterIsUmkm ? 'UMKM' : 'kandidat' }}">{{ old('catatan') }}</textarea>
                        </div>
                        @if ($errors->has('catatan'))
                            <div class="hint err" dusk="galat-catatan">{{ $errors->first('catatan') }}</div>
                        @else
                            <div class="hint">Wajib diisi saat menolak pembatalan.</div>
                        @endif
                    </div>

                    <div>
                        <button type="submit" class="btn p" dusk="kirim-tanggapan-pembatalan">
                            <i data-lucide="send" class="ic" width="16" height="16"></i>Kirim Tanggapan
                        </button>
                    </div>
                    <div class="sub">Pihak yang mengajukan, waktu, alasan, dan keputusan Anda akan dicatat.</div>
                </form>
                @endif
            </section>

            {{-- Kesepakatan terkait --}}
            <section class="card" dusk="kesepakatan-terkait">
                <div class="ch"><i data-lucide="file-text" class="ic" width="20" height="20"></i><h3>Kesepakatan Terkait</h3></div>
                <div class="b">{{ $project->title }}</div>
                <div class="sub">{{ $code }} · {{ $role === 'umkm' ? $candidate?->full_name : $umkm?->business_name }}</div>
                <dl class="pp-kv mt12">
                    <dt>Status</dt>
                    <dd><span class="bd {{ $agreement->status->badge() }}" dusk="status-kesepakatan">{{ $agreement->status->label() }}</span></dd>
                    <dt>Progres</dt>
                    <dd dusk="progres-terkait">{{ $progress !== null ? $progress.'%' : 'Belum ada laporan' }}</dd>
                    <dt>Kompensasi</dt>
                    <dd class="num">{{ $terms['total'] }} · {{ $terms['count'] }} termin</dd>
                    <dt>Tenggat</dt>
                    <dd>{{ $deadline['date'] }}</dd>
                </dl>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
    (() => {
        const form = document.querySelector('[data-tanggapan-pembatalan]');
        if (!form) { return; }
        form.addEventListener('submit', () => {
            const button = form.querySelector('button[type="submit"]');
            if (button) { button.disabled = true; }
        });
        window.addEventListener('pageshow', (e) => {
            if (e.persisted) { form.querySelector('button[type="submit"]').disabled = false; }
        });
    })();
    </script>
@endpush
