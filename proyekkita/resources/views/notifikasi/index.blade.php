{{--
    [PBI-41] Notifikasi Aktivitas: halaman yang sama untuk Admin, UMKM, dan Kandidat.
    Data dari NotificationController@index.

    Variabel: $filter ('semua' | 'belum-dibaca' | 'sudah-dibaca'), $tabs (filter => label),
              $type (slug jenis aktivitas atau null), $types (slug => label),
              $counts (filter => jumlah), $items (paginator Notification)

    Aksi:
      - "Lihat aktivitas"           -> notifikasi.buka (ditandai dibaca + diarahkan ke halaman terkait)
      - "Tandai dibaca"             -> notifikasi.dibaca        (hanya untuk yang belum dibaca)
      - "Hapus"                     -> notifikasi.hapus
      - "Tandai semua dibaca"       -> notifikasi.dibaca-semua  (nonaktif bila tidak ada yang belum dibaca)
      - "Hapus yang sudah dibaca"   -> notifikasi.hapus-dibaca  (nonaktif bila tidak ada yang sudah dibaca)
--}}
@extends('layouts.app')
@section('title', 'Notifikasi')

@use('App\Services\NotificationService')
@use('App\Support\NotificationPresenter')
@use('App\Support\SelectionPresenter')

@push('styles')
<style>
    .nf-list{padding:4px 0}
    .nf-item{display:flex;gap:14px;align-items:flex-start;padding:16px 24px;border-top:1px solid var(--line)}
    .nf-item:first-child{border-top:0}
    .nf-item.unread{background:#F7F8FF}
    .nf-ico{flex:none;width:40px;height:40px;border-radius:10px;display:grid;place-items:center;background:var(--grey);color:var(--ink2)}
    .nf-item.unread .nf-ico{background:var(--pril);color:var(--pri)}
    .nf-body{flex:1;min-width:0}
    .nf-meta{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .nf-msg{margin-top:6px;font-size:14.5px;color:var(--ink2);overflow-wrap:anywhere}
    .nf-item.unread .nf-msg{color:var(--ink);font-weight:500}
    .nf-dot{width:8px;height:8px;border-radius:50%;background:var(--pri2);display:inline-block}
    .nf-acts{display:flex;gap:8px;flex:none;align-items:center;flex-wrap:wrap;justify-content:flex-end}
    .nf-acts form{display:inline}
    .nf-pager{display:flex;align-items:center;justify-content:center;gap:14px;margin-top:22px}
    @media (max-width:760px){
        .nf-item{flex-wrap:wrap}
        .nf-acts{width:100%;justify-content:flex-start;padding-left:54px}
        .ph{flex-wrap:wrap}
        .ph .act{margin-left:0}
    }
</style>
@endpush

@section('content')
    <div class="ph">
        <div>
            <h1>Notifikasi</h1>
            <p>Pantau aktivitas terbaru yang berkaitan dengan akun Anda, lalu tandai dibaca atau hapus yang tidak diperlukan.</p>
        </div>
        <div class="act">
            <form method="POST" action="{{ route('notifikasi.dibaca-semua') }}" data-nf-once>
                @csrf
                @method('PATCH')
                <button type="submit" class="btn o" dusk="tandai-semua-dibaca" @disabled($counts[NotificationService::FILTER_UNREAD] === 0)>
                    <i data-lucide="check-check" class="ic" width="16" height="16"></i>Tandai semua dibaca
                </button>
            </form>
            <form method="POST" action="{{ route('notifikasi.hapus-dibaca') }}" data-nf-once
                  data-nf-confirm="Hapus {{ $counts[NotificationService::FILTER_READ] }} notifikasi yang sudah dibaca? Tindakan ini tidak dapat dibatalkan.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn r" dusk="hapus-sudah-dibaca" @disabled($counts[NotificationService::FILTER_READ] === 0)>
                    <i data-lucide="trash-2" class="ic" width="16" height="16"></i>Hapus yang sudah dibaca
                </button>
            </form>
        </div>
    </div>

    <nav class="tabs" aria-label="Filter notifikasi" dusk="tab-notifikasi">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('notifikasi.index', array_filter(['status' => $key === NotificationService::FILTER_ALL ? null : $key, 'jenis' => $type])) }}"
               class="{{ $filter === $key ? 'on' : '' }}" dusk="tab-{{ $key }}">
                {{ $label }}<span>{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- [TC-PBI41-004] Filter Jenis Aktivitas: alamat memuat ?jenis=..., status yang dipilih tetap dipertahankan. --}}
    <form method="GET" action="{{ route('notifikasi.index') }}" class="row mb16" style="gap:10px;align-items:center" dusk="form-filter-jenis">
        @if ($filter !== NotificationService::FILTER_ALL)
            <input type="hidden" name="status" value="{{ $filter }}">
        @endif
        <label for="filter-jenis" class="sub">Jenis Aktivitas</label>
        <div class="in" style="width:220px">
            <select id="filter-jenis" name="jenis" dusk="filter-jenis" onchange="this.form.submit()">
                <option value="">Semua jenis</option>
                @foreach ($types as $slug => $label)
                    <option value="{{ $slug }}" @selected($type === $slug)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <noscript><button type="submit" class="btn o sm">Terapkan</button></noscript>
    </form>

    @if ($items->isEmpty())
        <div class="card" dusk="notifikasi-kosong">
            <div class="empty">
                <i data-lucide="bell-off" class="ic" width="34" height="34"></i>
                @if ($counts[NotificationService::FILTER_ALL] === 0)
                    <div class="b">{{ NotificationService::EMPTY_MESSAGE }}</div>
                    <div>Aktivitas penting terkait akun Anda akan muncul di sini.</div>
                @else
                    <div class="b">{{ NotificationService::EMPTY_FILTER_MESSAGE }}</div>
                    <a href="{{ route('notifikasi.index') }}" style="font-weight:600">Lihat semua notifikasi</a>
                @endif
            </div>
        </div>
    @else
        <div class="card" style="padding:0" dusk="daftar-notifikasi">
            <div class="nf-list">
                @foreach ($items as $item)
                    @php
                        $category = NotificationPresenter::category($item);
                        $link = NotificationPresenter::link($item, auth()->user());
                    @endphp
                    <div class="nf-item {{ $item->is_read ? '' : 'unread' }}" dusk="notifikasi-{{ $item->id }}" data-status="{{ $item->is_read ? 'dibaca' : 'belum-dibaca' }}">
                        <div class="nf-ico"><i data-lucide="{{ $category['icon'] }}" class="ic" width="20" height="20"></i></div>

                        <div class="nf-body">
                            <div class="nf-meta">
                                @unless ($item->is_read)
                                    <span class="nf-dot" title="Belum dibaca" dusk="penanda-belum-dibaca"></span>
                                @endunless
                                <span class="bd {{ $category['badge'] }}" dusk="jenis-notifikasi">{{ $category['label'] }}</span>
                                <span class="sub" title="{{ SelectionPresenter::dateTime($item->created_at) }}" dusk="waktu-notifikasi">{{ NotificationPresenter::relativeTime($item) }}</span>
                            </div>
                            <div class="nf-msg" dusk="pesan-notifikasi">{{ $item->message }}</div>
                        </div>

                        <div class="nf-acts">
                            @if ($link)
                                <a href="{{ route('notifikasi.buka', $item->id) }}" class="btn ob sm" dusk="lihat-aktivitas-{{ $item->id }}">
                                    <i data-lucide="arrow-up-right" class="ic" width="14" height="14"></i>Lihat aktivitas
                                </a>
                            @endif
                            @unless ($item->is_read)
                                <form method="POST" action="{{ route('notifikasi.dibaca', $item->id) }}" data-nf-once>
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn o sm" dusk="tandai-dibaca-{{ $item->id }}">
                                        <i data-lucide="check" class="ic" width="14" height="14"></i>Tandai dibaca
                                    </button>
                                </form>
                            @endunless
                            <form method="POST" action="{{ route('notifikasi.hapus', $item->id) }}" data-nf-once data-nf-confirm="Hapus notifikasi ini?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn r sm" dusk="hapus-notifikasi-{{ $item->id }}" title="Hapus notifikasi">
                                    <i data-lucide="trash-2" class="ic" width="14" height="14"></i>Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @if ($items->hasPages())
            <nav class="nf-pager" aria-label="Halaman">
                @if ($items->onFirstPage())
                    <span class="btn o sm dis">Sebelumnya</span>
                @else
                    <a class="btn o sm" href="{{ $items->previousPageUrl() }}" dusk="halaman-sebelumnya">Sebelumnya</a>
                @endif
                <span class="sub">Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }}</span>
                @if ($items->hasMorePages())
                    <a class="btn o sm" href="{{ $items->nextPageUrl() }}" dusk="halaman-berikutnya">Berikutnya</a>
                @else
                    <span class="btn o sm dis">Berikutnya</span>
                @endif
            </nav>
        @endif
    @endif
@endsection

@push('scripts')
<script>
(() => {
    // Konfirmasi sebelum menghapus, dan cegah klik ganda saat formulir dikirim.
    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-nf-once]');
        if (!form) { return; }
        const message = form.dataset.nfConfirm;
        if (message && !window.confirm(message)) {
            event.preventDefault();
            return;
        }
        const button = form.querySelector('button[type="submit"]');
        if (button) { button.disabled = true; button.dataset.nfBusy = '1'; }
    });
    // Saat kembali lewat tombol Back, aktifkan lagi hanya tombol yang tadi dinonaktifkan oleh skrip ini.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            document.querySelectorAll('button[data-nf-busy]').forEach((b) => { b.disabled = false; delete b.dataset.nfBusy; });
        }
    });
})();
</script>
@endpush
