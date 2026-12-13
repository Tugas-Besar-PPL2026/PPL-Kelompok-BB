{{--
    [PBI-27, PBI-28 / FR-12] Bagian pembatalan pada detail kesepakatan (UMKM dan Kandidat).
    Dipanggil dari kesepakatan/_detail.blade.php di panel "Status Kesepakatan".

    Variabel: $detail (AgreementListService::detail), $role ('umkm' | 'kandidat')

    Tampilan sesuai keadaan:
      - Aktif, tidak ada permintaan          -> tombol "Ajukan Pembatalan" + dialog (mockup 4.5.26)      PBI-27
      - Aktif, permintaan dari saya          -> info "menunggu tanggapan pihak lain"                      PBI-27
      - Aktif, permintaan dari pihak lain    -> info + tombol "Tanggapi Permintaan" (mockup 4.5.27)       PBI-28
      - Riwayat permintaan yang sudah ditanggapi (disetujui/ditolak) selalu ditampilkan.
    Dialog memakai .overlay/.modal dari public/css/app.css dan dikirim ke @stack('modals').
    Error validasi memakai error bag "pembatalan"; bila ada error, dialog dibuka ulang otomatis.
--}}
@php
    use App\Enums\AgreementStatus;
    use App\Enums\CancellationStatus;
    use App\Support\SelectionPresenter;

    $agreement = $detail['agreement'];
    $pending = $detail['pendingCancellation'];
    $history = $detail['cancellations']->reject(fn ($c) => $c->status === CancellationStatus::Pending);
    $me = auth()->user();
    $isActive = $agreement->status === AgreementStatus::Active;
    $mine = $pending && $pending->isRequestedBy($me);
    $counterpart = $role === 'umkm' ? 'kandidat' : 'UMKM';
    $counterpartName = $role === 'umkm' ? $detail['candidate']?->full_name : $detail['umkm']?->business_name;
    $cancelErrors = $errors->getBag('pembatalan');
    $partyLabel = fn ($c) => $c->requester?->isUmkm() ? 'UMKM' : 'Kandidat';
    // [PBI-27] Nama pengaju: nama usaha bila UMKM, nama lengkap bila kandidat.
    $requesterName = fn ($c) => $c->requester?->isUmkm() ? $detail['umkm']?->business_name : $detail['candidate']?->full_name;
@endphp

@include('kesepakatan._gaya-pembatalan-progres')

<div dusk="bagian-pembatalan">
    @if ($isActive && $pending && $mine)
        <div class="al warn mt16" dusk="info-pembatalan-menunggu">
            <i data-lucide="clock" class="ic" width="18" height="18"></i>
            <div>
                <b>Pengajuan pembatalan menunggu tanggapan {{ $counterpart }}</b>
                <span class="d">
                    Status: <span class="bd {{ $pending->status->badge() }}" dusk="status-pengajuan-pembatalan">{{ $pending->status->label() }}</span><br>
                    Diajukan oleh <span dusk="pengaju-pembatalan">{{ $requesterName($pending) }}</span>
                    pada <span dusk="waktu-pengajuan-pembatalan">{{ SelectionPresenter::dateTime($pending->created_at) }}</span>.<br>
                    Alasan: <span class="pp-note" dusk="alasan-pengajuan-pembatalan">{{ $pending->reason }}</span>
                </span>
            </div>
        </div>
    @elseif ($isActive && $pending)
        <div class="al warn mt16" dusk="info-pembatalan-perlu-tanggapan">
            <i data-lucide="triangle-alert" class="ic" width="18" height="18"></i>
            <div>
                <b>{{ $counterpartName }} mengajukan pembatalan kesepakatan</b>
                <span class="d">
                    Status: <span class="bd {{ $pending->status->badge() }}" dusk="status-pengajuan-pembatalan">{{ $pending->status->label() }}</span><br>
                    Diajukan <span dusk="waktu-pengajuan-pembatalan">{{ SelectionPresenter::dateTime($pending->created_at) }}</span>.
                    Pembatalan hanya berlaku jika Anda menyetujuinya.<br>
                    Alasan: <span class="pp-note" dusk="alasan-pengajuan-pembatalan">{{ $pending->reason }}</span>
                </span>
            </div>
        </div>
        <div class="pp-btns">
            <a href="{{ route($role.'.kesepakatan.pembatalan.show', [$agreement, $pending]) }}" class="btn p" dusk="tanggapi-pembatalan">
                <i data-lucide="reply" class="ic" width="16" height="16"></i>Tanggapi Permintaan Pembatalan
            </a>
        </div>
    @elseif ($isActive)
        <div class="pp-btns">
            <button type="button" class="btn r" data-pembatalan-open="dialog-pembatalan" dusk="ajukan-pembatalan">
                <i data-lucide="circle-x" class="ic" width="16" height="16"></i>Ajukan Pembatalan
            </button>
        </div>
    @endif

    @if ($history->isNotEmpty())
        <div class="pp-hist" dusk="riwayat-pembatalan">
            <div class="h">Riwayat permintaan pembatalan</div>
            <div class="tl">
                @foreach ($history as $item)
                    <div class="it {{ $item->status === CancellationStatus::Approved ? 'g' : 'r' }}" dusk="item-pembatalan-{{ $item->id }}">
                        <div class="t1">
                            Diajukan {{ $partyLabel($item) }} · <span class="bd {{ $item->status->badge() }}">{{ $item->status->label() }}</span>
                        </div>
                        <div class="t2">
                            {{ SelectionPresenter::dateTime($item->created_at) }}
                            @if ($item->responded_at) · ditanggapi {{ SelectionPresenter::dateTime($item->responded_at) }} @endif
                        </div>
                        <div class="t3">Alasan: {{ $item->reason }}</div>
                        @if (filled($item->response_note))
                            <div class="t3">Catatan tanggapan: {{ $item->response_note }}</div>
                        @endif
                        {{-- [PBI-28] Halaman Permintaan Pembatalan versi baca saja --}}
                        <div class="t3"><a href="{{ route($role.'.kesepakatan.pembatalan.show', [$agreement, $item]) }}" dusk="lihat-pembatalan-{{ $item->id }}">Lihat permintaan pembatalan</a></div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

@if ($isActive && ! $pending)
    @push('modals')
        <div class="overlay {{ $cancelErrors->any() ? 'show' : '' }}" id="dialog-pembatalan" data-pembatalan-overlay style="z-index:1000"
             role="dialog" aria-modal="true" aria-labelledby="dialog-pembatalan-judul" dusk="dialog-pembatalan">
            <div class="modal" style="width:540px">
                <div class="mh">
                    <i data-lucide="circle-x" class="ic" width="22" height="22" style="color:var(--bad)"></i>
                    <h3 id="dialog-pembatalan-judul">Ajukan Pembatalan Kesepakatan</h3>
                </div>

                <form method="POST" action="{{ route($role.'.kesepakatan.pembatalan.store', $agreement) }}" novalidate data-pembatalan-form dusk="form-pembatalan">
                    @csrf
                    <div class="mb">
                        <div class="pp-box" dusk="ringkasan-pembatalan">
                            <div class="b">{{ $detail['project']->title }}</div>
                            <div class="sub">
                                {{ $detail['code'] }} · bersama {{ $counterpartName }}
                                @if ($detail['latestProgress'] !== null) · progres {{ $detail['latestProgress'] }}% @endif
                            </div>
                        </div>

                        <div class="fl mt16">
                            <label for="alasan_pembatalan">Alasan pembatalan <span class="req">*</span></label>
                            <div class="in ta {{ $cancelErrors->has('alasan_pembatalan') ? 'err' : '' }}">
                                <textarea id="alasan_pembatalan" name="alasan_pembatalan" rows="4" maxlength="1000" dusk="input-alasan-pembatalan" placeholder="Jelaskan alasan kerja sama tidak dapat dilanjutkan">{{ old('alasan_pembatalan') }}</textarea>
                            </div>
                            @if ($cancelErrors->has('alasan_pembatalan'))
                                <div class="hint err" dusk="galat-alasan-pembatalan">{{ $cancelErrors->first('alasan_pembatalan') }}</div>
                            @endif
                        </div>

                        <div class="al warn mt16">
                            <i data-lucide="triangle-alert" class="ic" width="18" height="18"></i>
                            <div>
                                <b>Pembatalan berlaku setelah disetujui {{ $counterpart }}</b>
                                <span class="d">
                                    Jika {{ $counterpartName }} menyetujui, status kesepakatan menjadi <b>Dibatalkan</b>, termin yang belum
                                    dibayar ikut dibatalkan, dan kuota proyek kembali tersedia. Riwayat progres, penyerahan, dan pembayaran
                                    yang sudah tercatat tetap tersimpan.
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="mf">
                        <button type="button" class="btn o" data-pembatalan-close dusk="batal-dialog-pembatalan">Batal</button>
                        <button type="submit" class="btn rf" dusk="kirim-pembatalan">
                            <i data-lucide="send" class="ic" width="16" height="16"></i>Kirim Pengajuan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endpush

    @once
        @push('scripts')
            <script>
            (() => {
                document.addEventListener('click', (event) => {
                    const opener = event.target.closest('[data-pembatalan-open]');
                    if (opener) {
                        const dialog = document.getElementById(opener.dataset.pembatalanOpen);
                        if (dialog) {
                            dialog.classList.add('show');
                            const field = dialog.querySelector('textarea');
                            if (field) { field.focus(); }
                        }
                        return;
                    }
                    const closer = event.target.closest('[data-pembatalan-close]');
                    if (closer) {
                        closer.closest('.overlay').classList.remove('show');
                        return;
                    }
                    if (event.target.matches('.overlay[data-pembatalan-overlay]')) {
                        event.target.classList.remove('show');
                    }
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        document.querySelectorAll('.overlay.show[data-pembatalan-overlay]').forEach((o) => o.classList.remove('show'));
                    }
                });

                // Cegah klik ganda saat permintaan dikirim.
                document.addEventListener('submit', (event) => {
                    const form = event.target.closest('form[data-pembatalan-form]');
                    const button = form ? form.querySelector('button[type="submit"]') : null;
                    if (button) { button.disabled = true; }
                });
                window.addEventListener('pageshow', (event) => {
                    if (event.persisted) {
                        document.querySelectorAll('form[data-pembatalan-form] button[type="submit"]').forEach((b) => { b.disabled = false; });
                    }
                });
            })();
            </script>
        @endpush
    @endonce
@endif
