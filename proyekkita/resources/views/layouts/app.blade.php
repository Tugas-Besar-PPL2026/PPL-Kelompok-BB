{{--
    Layout utama untuk semua halaman setelah login (admin, UMKM, kandidat).
    Navbar dan sidebar sudah ada di sini, jadi halaman lain cukup:

        @extends('layouts.app')
        @section('title', 'Judul Halaman')
        @section('content') ...isi halaman... @endsection

    Pesan session('success'), session('warning'), dan session('error') juga ditampilkan otomatis di sini.
--}}
@php
    $authUser = $authUser ?? $user ?? auth()->user();

    $roleValue = data_get($authUser, 'role.value')
        ?? (is_string(data_get($authUser, 'role')) ? data_get($authUser, 'role') : 'kandidat');

    $isUmkm = method_exists($authUser, 'isUmkm') ? $authUser->isUmkm() : ($roleValue === 'umkm');
    $isKandidat = method_exists($authUser, 'isKandidat') ? $authUser->isKandidat() : ($roleValue === 'kandidat');
    $isAdmin = method_exists($authUser, 'isAdmin') ? $authUser->isAdmin() : ($roleValue === 'admin');

    $navName = $navName ?? match (true) {
        $isUmkm => data_get($authUser, 'umkmProfile.business_name') ?? data_get($authUser, 'name') ?? 'UMKM Mitra',
        $isKandidat => data_get($authUser, 'candidateProfile.full_name') ?? data_get($authUser, 'name') ?? 'Fajar Pratama',
        default => data_get($authUser, 'name') ?? 'Pengguna',
    };

    $university = data_get($authUser, 'candidateProfile.university');
    $roleLabel = method_exists(data_get($authUser, 'role'), 'label')
        ? $authUser->role->label()
        : ($isUmkm ? 'UMKM' : ($isAdmin ? 'Administrator' : 'Kandidat'));

    $navRole = $navRole ?? match (true) {
        $isAdmin => 'Administrator',
        $isKandidat && filled($university) => 'Kandidat · ' . $university,
        default => $roleLabel,
    };

    $navInitials = $navInitials ?? (collect(preg_split('/\s+/', trim((string) $navName)))
        ->filter()
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->join('') ?: 'PK');

    $navUnread = isset($navUnread)
        ? (int) $navUnread
        : (method_exists($authUser, 'notifications') ? (int) $authUser->notifications()->unread()->count() : 0);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') · ProyekKita</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body>
    @include('layouts.partials.navbar', [
        'authUser' => $authUser,
        'navName' => $navName,
        'navRole' => $navRole,
        'navInitials' => $navInitials,
        'navUnread' => $navUnread,
    ])

    <div class="wrap">
        @include('layouts.partials.sidebar', [
            'authUser' => $authUser,
            'navName' => $navName,
            'navInitials' => $navInitials,
            'navUnread' => $navUnread,
        ])

        <main class="main">
            @if (session('success'))
                <div class="al ok mb16"><i data-lucide="circle-check" class="ic" width="19" height="19"></i><div>{{ session('success') }}</div></div>
            @endif
            @if (session('warning'))
                <div class="al warn mb16" dusk="peringatan"><i data-lucide="triangle-alert" class="ic" width="19" height="19"></i><div>{{ session('warning') }}</div></div>
            @endif
            @if (session('error'))
                <div class="al bad mb16"><i data-lucide="circle-alert" class="ic" width="19" height="19"></i><div>{{ session('error') }}</div></div>
            @endif

            @yield('content')
        </main>
    </div>

    @stack('modals')

    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        });
    </script>
    @stack('scripts')
</body>
</html>