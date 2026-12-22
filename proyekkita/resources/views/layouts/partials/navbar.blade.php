@php
    $navUser = $authUser ?? $user ?? auth()->user();
    $roleValue = data_get($navUser, 'role.value')
        ?? (is_string(data_get($navUser, 'role')) ? data_get($navUser, 'role') : 'kandidat');

    $navRole = $navRole
        ?? (method_exists(data_get($navUser, 'role'), 'label')
            ? $navUser->role->label()
            : ($roleValue === 'umkm' ? 'UMKM' : ($roleValue === 'admin' ? 'Administrator' : 'Kandidat')));

    $navName = $navName
        ?? data_get($navUser, 'candidateProfile.full_name')
        ?? data_get($navUser, 'umkmProfile.business_name')
        ?? data_get($navUser, 'name')
        ?? 'Fajar Pratama';

    $navInitials = $navInitials
        ?? (collect(explode(' ', trim($navName)))
            ->filter()
            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
            ->take(2)
            ->implode('') ?: 'FP');

    $navUnread = (int) ($navUnread ?? 0);
@endphp

{{-- Navbar atas: logo, lonceng notifikasi, dan identitas pengguna yang sedang login. --}}
<header class="top">
    <a href="{{ url('/') }}" class="logo">
        <i data-lucide="network" class="ic" width="26" height="26"></i>ProyekKita
    </a>

    <div class="tright">
        <a href="{{ Route::has('notifikasi.index') ? route('notifikasi.index') : '#' }}" class="bell" title="Notifikasi" dusk="lonceng-notifikasi">
            <i data-lucide="bell" class="ic" width="21" height="21"></i>
            @if ($navUnread > 0)
                <b dusk="badge-lonceng">{{ $navUnread > 99 ? '99+' : $navUnread }}</b>
            @endif
        </a>

        <div class="uchip">
            <div class="av">{{ $navInitials }}</div>
            <div>
                <div class="n">{{ $navName }}</div>
                <div class="r">{{ $navRole }}</div>
            </div>
        </div>
    </div>
</header>