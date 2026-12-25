{{-- Navbar atas: logo, lonceng notifikasi, dan identitas pengguna yang sedang login. --}}
@php
    $navUnread = (int) ($navUnread ?? 0);
    $navInitials =$navInitials ?? 'ME';
    $navName =$navName ?? 'Pengguna';
    $navRole =$navRole ?? '';
@endphp

<header class="top">
    <a href="{{ url('/') }}" class="logo">
        <i data-lucide="network" class="ic" width="26" height="26"></i>ProyekKita
    </a>

    <div class="tright">
        <a href="{{ Route::has('notifikasi.index') ? route('notifikasi.index') : '#' }}" class="bell" title="Notifikasi" dusk="lonceng-notifikasi">
            <i data-lucide="bell" class="ic" width="21" height="21"></i>
            @if ($navUnread > 0)
                <b dusk="badge-lonceng">{{ $navUnread > 99 ? '99+' :$navUnread }}</b>
            @endif
        </a>

        <div class="uchip">
            <div class="av">{{ $navInitials }}</div>
            <div>
                <div class="n">{{ $navName }}</div>
                @if ($navRole !== '')
                    <div class="r">{{ $navRole }}</div>
                @endif
            </div>
        </div>
    </div>
</header>