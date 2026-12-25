<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluasi Kandidat - ProyekKita</title>
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <style>
        /* DUSK-CHECK-CSS-ACTIVE */
        @media (min-width: 1024px) {
            main.flex-1 {
                padding: 10px 20px 14px !important;
            }
            main .max-w-\[1120px\] > .mb-2\.5 {
                margin-bottom: 5px !important;
            }
            .eval-layout-grid {
                display: grid !important;
                grid-template-columns: minmax(0, 1fr) 292px !important;
                gap: 10px 16px !important;
                align-items: start !important;
                margin-top: 6px !important;
            }
            .eval-left-col {
                display: flex !important;
                flex-direction: column !important;
                gap: 8px !important;
                min-width: 0 !important;
            }
            main aside.eval-right-aside {
                margin-top: 56px !important;
                min-height: 252px !important;
            }
        }
        main textarea[dusk="input-comment"] {
            height: 40px !important;
            min-height: 40px !important;
            padding-top: 6px !important;
            padding-bottom: 6px !important;
        }
    </style>
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] antialiased">
@php
    $businessName = $umkmProfile->business_name ?? (Auth::user()->name ?? 'Sweet Crumbs Bakery');
    $initials = collect(explode(' ', trim($businessName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $initials = $initials !== '' ? $initials : 'SC';

    $candidateDisplayName = $candidateName ?? ($candidate->name ?? '-');
    $candidateInitials = collect(explode(' ', trim($candidateDisplayName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $candidateInitials = $candidateInitials !== '' ? $candidateInitials : '-';

    $statusValue = $agreement->status instanceof \BackedEnum
        ? $agreement->status->value
        : (string) $agreement->status;

    $agreementCode = 'KSP-' . date('Y') . '-' . str_pad((string) $agreement->id, 3, '0', STR_PAD_LEFT);
    $periodText = '';
    if (! empty($agreement->start_date) && ! empty($agreement->deadline)) {
        $periodText = ' · ' . \Illuminate\Support\Carbon::parse($agreement->start_date)->locale('id')->translatedFormat('d M')
            . ' – ' . \Illuminate\Support\Carbon::parse($agreement->deadline)->locale('id')->translatedFormat('d M Y');
    } elseif (! empty($agreement->deadline)) {
        $periodText = ' · Tenggat ' . \Illuminate\Support\Carbon::parse($agreement->deadline)->locale('id')->translatedFormat('d M Y');
    }

    $ratingLabels = [
        1 => 'Sangat kurang',
        2 => 'Kurang',
        3 => 'Cukup',
        4 => 'Baik',
        5 => 'Sangat baik',
    ];
    $selectedRating = (int) old('rating', 0);
    $badgeCount = $unreadNotificationCount ?? ($notificationCount ?? 0);

    $others = collect($otherEvaluations ?? [])->filter(function ($row) use ($agreement) {
        $rowAgreementId = $row instanceof \App\Models\Agreement
            ? $row->id
            : (data_get($row, 'agreement.id') ?? data_get($row, 'agreement_id'));

        return $rowAgreementId !== ($agreement->id ?? null);
    });
@endphp

<div class="min-h-screen flex flex-col">
    <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between sticky top-0 z-20">
        <a href="{{ route('umkm.proyek.index') }}" class="flex items-center gap-2.5 text-[#2563EB] font-bold text-xl tracking-tight">
            <svg class="w-6 h-6 text-[#2563EB] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" aria-hidden="true">
                <rect x="9.25" y="3" width="5.5" height="5.5" rx="1.1" />
                <rect x="3" y="15.5" width="5.5" height="5.5" rx="1.1" />
                <rect x="15.5" y="15.5" width="5.5" height="5.5" rx="1.1" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.5v3.25m0 0H5.75V15.5m6.25-3.75h6.25V15.5" />
            </svg>
            <span>ProyekKita</span>
        </a>

        <div class="flex items-center gap-4">
            <a href="{{ \Illuminate\Support\Facades\Route::has('notifikasi.index') ? route('notifikasi.index') : '#' }}"
               class="relative p-1.5 text-slate-700 hover:text-slate-900 rounded-lg hover:bg-slate-100" aria-label="Notifikasi">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                </svg>
                @if ($badgeCount > 0)
                    <span class="absolute -top-0.5 -right-0.5 min-w-[16px] h-[16px] px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center leading-none">
                        {{ $badgeCount }}
                    </span>
                @endif
            </a>

            <div class="flex items-center gap-3 pl-1">
                <div class="w-9 h-9 rounded-full bg-blue-100 text-[#2563EB] font-semibold text-xs flex items-center justify-center">
                    {{ $initials }}
                </div>
                <div class="hidden sm:block leading-tight">
                    <div class="text-sm font-semibold text-slate-800">{{ $businessName }}</div>
                    <div class="text-xs text-slate-500">UMKM</div>
                </div>
            </div>
        </div>
    </header>

    <div class="flex-1 flex">
        <aside class="w-64 bg-white border-r border-slate-200 hidden lg:flex flex-col justify-between p-4">
            <div class="space-y-4">
                <div class="p-3.5 rounded-xl border border-slate-200 bg-white flex items-start gap-3">
                    <div class="w-10 h-10 rounded-lg bg-blue-50 text-[#2563EB] font-bold text-sm flex items-center justify-center shrink-0 mt-0.5">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-slate-900 leading-snug break-words">{{ $businessName }}</div>
                        <span class="inline-flex items-center gap-1 mt-1.5 px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Terverifikasi</span>
                        </span>
                    </div>
                </div>

                <nav class="space-y-1 text-sm">
                    <a href="{{ route('umkm.profil.edit') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-[18px] h-[18px] text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M6 21V6a1 1 0 011-1h10a1 1 0 011 1v15M9 9h2m2 0h2M9 13h2m2 0h2M11 21v-4h2v4" />
                        </svg>
                        <span>Profil Usaha</span>
                    </a>
                    <a href="{{ route('umkm.proyek.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-[18px] h-[18px] text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 6V5a2 2 0 012-2h2a2 2 0 012 2v1m-9 0h12a2 2 0 012 2v10a2 2 0 01-2 2H6a2 2 0 01-2-2V8a2 2 0 012-2zm0 6h12" />
                        </svg>
                        <span>Proyek Saya</span>
                    </a>
                    <a href="{{ route('umkm.seleksi.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-[18px] h-[18px] text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                        </svg>
                        <span>Seleksi Kandidat</span>
                    </a>
                    <a href="{{ route('umkm.kesepakatan.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-[18px] h-[18px] text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="m11 17 2 2a1 1 0 1 0 3-3" />
                            <path d="m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-.88.88a1 1 0 1 1-3-3l2.81-2.81a5.79 5.79 0 0 1 7.06-.87l.47.28a2 2 0 0 0 1.42.25L21 4" />
                            <path d="m21 3 1 11h-2" />
                            <path d="M3 3 2 14l6.5 6.5a1 1 0 1 0 3-3" />
                            <path d="M3 4h8" />
                        </svg>
                        <span>Kesepakatan &amp; Progres</span>
                    </a>
                    @if (\Illuminate\Support\Facades\Route::has('umkm.pembayaran.index'))
                        <a href="{{ route('umkm.pembayaran.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                            <svg class="w-[18px] h-[18px] text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="2.5" y="5.5" width="19" height="13" rx="2.2" />
                                <path stroke-linecap="round" d="M2.5 10h19" />
                            </svg>
                            <span>Pembayaran</span>
                        </a>
                    @endif
                    <a href="{{ route('umkm.evaluasi.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg bg-[#2563EB] text-white font-semibold shadow-sm">
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                        </svg>
                        <span>Evaluasi</span>
                    </a>
                    @if (\Illuminate\Support\Facades\Route::has('notifikasi.index'))
                        <a href="{{ route('notifikasi.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                            <span class="flex items-center gap-3">
                                <svg class="w-[18px] h-[18px] text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                                </svg>
                                <span>Notifikasi</span>
                            </span>
                            @if ($badgeCount > 0)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-[#2563EB]">
                                    {{ $badgeCount }}
                                </span>
                            @endif
                        </a>
                    @endif
                </nav>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="pt-4 border-t border-slate-200">
                @csrf
                <button type="submit" class="w-full flex items-center gap-2.5 px-3.5 py-2 rounded-lg text-sm font-medium text-slate-600 hover:text-red-600 hover:bg-red-50 transition">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </aside>

        <main class="flex-1 px-6 py-3 lg:px-7 lg:py-3">
            <div class="max-w-[1120px]">
                <div class="mb-2">
                    <h1 class="text-[20px] font-bold text-[#0F172A] tracking-[-0.02em] leading-[1.2]">Evaluasi Kandidat</h1>
                    <p class="text-[11.5px] text-slate-500 mt-0.5 leading-[1.3]">Berikan penilaian terhadap kinerja kandidat setelah kesepakatan selesai.</p>
                </div>

                @if (session('success'))
                    <div dusk="alert-success" class="mb-2 px-3.5 py-1.5 rounded-[10px] bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11.5px] font-medium">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div dusk="alert-error" class="mb-2 px-3.5 py-1.5 rounded-[10px] bg-red-50 border border-red-200 text-red-800 text-[11.5px]">
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($isCompleted)
                    <div class="mb-2 px-3.5 py-1.5 rounded-[10px] bg-[#f3fdf6] border border-[#ccefd9] flex items-start gap-2.5">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 mt-[1.5px]" aria-hidden="true">
                            <circle cx="12" cy="12" r="9.25" />
                            <path d="m8.75 12.15 2.2 2.25 4.55-4.85" />
                        </svg>
                        <div class="text-[11px] leading-[1.3] text-[#166534]">
                            <div class="font-semibold text-[#14532d]">Kesepakatan selesai</div>
                            <div>
                                Hasil pekerjaan disetujui dan seluruh termin dikonfirmasi diterima. Evaluasi sekarang dapat diberikan.
                                @if (\Illuminate\Support\Facades\Route::has('umkm.kesepakatan.show'))
                                    <a href="{{ route('umkm.kesepakatan.show', $agreement) }}" class="underline font-medium ml-1">Lihat Kesepakatan</a>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    <div dusk="evaluation-locked-status" class="mb-2 px-3.5 py-1.5 rounded-[10px] bg-amber-50 border border-amber-300 text-amber-900 text-[11px]">
                        Evaluasi hanya dapat dilakukan setelah kesepakatan berstatus <strong>Selesai</strong>.
                    </div>
                @endif

                <div class="eval-layout-grid grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_292px] gap-3 items-start mt-1.5">
                    <div class="eval-left-col space-y-2 min-w-0">
                        <div class="bg-white rounded-xl border border-[#e5e7eb] px-4 py-2 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-[#eff6ff] text-[#2563EB] font-bold text-[11px] flex items-center justify-center shrink-0">
                                    {{ $candidateInitials }}
                                </div>
                                <div class="min-w-0">
                                    <h2 class="text-[13px] font-semibold text-[#0F172A] truncate">{{ $candidateDisplayName }}</h2>
                                    <p class="text-[10.5px] text-slate-500 truncate mt-0.5">
                                        {{ $project->title ?? $project->name ?? '-' }} &middot; {{ $agreementCode }}{{ $periodText }}
                                    </p>
                                </div>
                            </div>

                            <span class="shrink-0 inline-flex items-center gap-[5px] px-[9px] py-[3px] rounded-full text-[10.5px] font-medium leading-none {{ $isCompleted ? 'bg-[#f4fdf7] text-[#16a34a] border border-[#bbf7d0]' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                @if ($isCompleted)
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" class="block shrink-0" aria-hidden="true">
                                        <path d="M4 21V4" />
                                        <path d="M4 5h14l-2.6 4.5L18 14H4" />
                                    </svg>
                                @endif
                                <span>{{ $isCompleted ? 'Selesai' : ucfirst($statusValue) }}</span>
                            </span>
                        </div>

                        <div class="bg-white rounded-xl border border-[#e5e7eb] px-4 py-2.5">
                            <div class="flex items-center gap-[7px] mb-1.5">
                                <svg width="14.5" height="14.5" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true">
                                    <path d="M12 3.5l2.75 5.57 6.15.9-4.45 4.33 1.05 6.12L12 17.65l-5.5 2.87 1.05-6.12-4.45-4.33 6.15-.9L12 3.5z" />
                                </svg>
                                <h2 class="text-[13px] font-semibold text-[#0F172A]">Evaluasi Kinerja Kandidat</h2>
                            </div>

                            @if ($existingEvaluation)
                                <div dusk="evaluation-readonly" class="space-y-2">
                                    <div class="p-3 rounded-xl bg-[#f8fbff] border border-[#dbeafe]">
                                        <p class="text-[10.5px] font-semibold uppercase tracking-wide text-[#1d4ed8] mb-1">
                                            Evaluasi Terkirim (Read-Only)
                                        </p>
                                        <p class="text-[12.5px] text-slate-800 mb-1">
                                            <strong>Rating:</strong>
                                            <span dusk="readonly-rating" class="font-semibold text-[#d97706]">
                                                {{ $existingEvaluation->rating }} / 5
                                            </span>
                                            <span class="text-slate-500">&middot; {{ $ratingLabels[$existingEvaluation->rating] ?? '' }}</span>
                                        </p>
                                        <p class="text-[12.5px] text-slate-800">
                                            <strong>Komentar:</strong>
                                            <span dusk="readonly-comment">{{ $existingEvaluation->comment }}</span>
                                        </p>
                                    </div>
                                </div>
                            @elseif (! $isCompleted)
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-[12.5px] text-slate-600">
                                    Form evaluasi terkunci karena status kesepakatan saat ini adalah <strong>{{ $statusValue }}</strong>.
                                </div>
                            @else
                                <form method="POST" action="{{ route('umkm.kesepakatan.evaluasi.store', $agreement) }}" class="space-y-1.5">
                                    @csrf

                                    <div>
                                        <label for="rating" class="block text-[11px] font-semibold text-slate-800 mb-0.5">
                                            Rating <span class="text-red-500">*</span>
                                        </label>

                                        <div class="flex items-center gap-3 flex-wrap">
                                            <div class="inline-flex items-center gap-[5px]" id="star-rating-buttons">
                                                @for ($i = 1; $i <= 5; $i++)
                                                    <button type="button"
                                                            data-star="{{ $i }}"
                                                            class="star-btn w-6 h-6 inline-flex items-center justify-center transition focus:outline-none hover:scale-[1.06] {{ $selectedRating >= $i ? 'text-[#f59e0b]' : 'text-[#cbd5e1]' }}"
                                                            aria-label="Pilih {{ $i }} bintang">
                                                        <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                            <path d="M12 2.6c.45 0 .87.25 1.08.66l2.38 4.82 5.32.77c.45.07.82.38.96.81.14.43.02.9-.3 1.21l-3.85 3.75.91 5.3c.08.45-.11.9-.48 1.16-.37.27-.86.3-1.26.09L12 18.3l-4.76 2.5c-.4.21-.89.18-1.26-.09-.37-.26-.56-.71-.48-1.16l.91-5.3-3.85-3.75c-.32-.31-.44-.78-.3-1.21.14-.43.51-.74.96-.81l5.32-.77 2.38-4.82c.21-.41.63-.66 1.08-.66z" />
                                                        </svg>
                                                    </button>
                                                @endfor
                                            </div>

                                            <span id="rating-label-text" class="text-[11.5px] font-semibold text-slate-800">
                                                @if ($selectedRating > 0)
                                                    {{ $selectedRating }} &middot; {{ $ratingLabels[$selectedRating] ?? '' }}
                                                @else
                                                    Pilih rating 1&ndash;5
                                                @endif
                                            </span>
                                        </div>

                                        <select id="rating" name="rating" dusk="input-rating" class="sr-only">
                                            <option value="">-- Pilih Rating (1&ndash;5) --</option>
                                            @for ($i = 1; $i <= 5; $i++)
                                                <option value="{{ $i }}" @selected($selectedRating === $i)>
                                                    {{ $i }} &middot; {{ $ratingLabels[$i] }}
                                                </option>
                                            @endfor
                                        </select>
                                        <p class="text-[9.5px] text-slate-400">Skala 1&ndash;5.</p>
                                    </div>

                                    <div>
                                        <label for="comment" class="block text-[11px] font-semibold text-slate-800 mb-0.5">
                                            Komentar
                                        </label>
                                        <textarea id="comment" name="comment" dusk="input-comment" rows="2" maxlength="1000"
                                                  placeholder="Desain rapi dan file siap cetak tanpa kendala di percetakan. Komunikatif, revisi dikerjakan cepat dan tepat sasaran."
                                                  class="w-full min-h-[40px] rounded-[9px] border border-[#e2e8f0] bg-white px-3 py-1.5 text-[11px] text-slate-700 leading-[1.3] resize-none focus:outline-none focus:border-[#2563EB]">{{ old('comment') }}</textarea>
                                        <p class="text-[9.5px] text-slate-400">Opsional, ditampilkan bersama rating.</p>
                                    </div>

                                    <div class="px-3 py-2 rounded-[9px] bg-[#fffbeb] border border-[#fde68a] flex items-center gap-2 text-[10.5px] leading-[1.3] text-[#92400e]">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true">
                                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                                            <line x1="12" y1="9" x2="12" y2="13" />
                                            <line x1="12" y1="17" x2="12.01" y2="17" />
                                        </svg>
                                        <span>Evaluasi hanya dapat diberikan satu kali untuk setiap kesepakatan dan tidak dapat diubah atau dihapus setelah dikirim.</span>
                                    </div>

                                    <div class="flex justify-end pt-0.5">
                                        <button type="submit" dusk="btn-submit-evaluation"
                                                class="inline-flex items-center gap-[6px] px-[13px] py-[6.5px] rounded-[8px] bg-[#2563EB] hover:bg-[#1d4ed8] text-white text-[11.5px] font-semibold transition">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M22 2 11 13" />
                                                <path d="m22 2-7 20-4-9-9-4 20-7z" />
                                            </svg>
                                            <span>Kirim Evaluasi</span>
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>

                    <aside class="eval-right-aside bg-white rounded-xl border border-[#e5e7eb] p-3 flex flex-col">
                        <h2 class="flex items-center gap-1.5 text-[12px] font-semibold text-[#0F172A] mb-2 leading-[1.2]">
                            <svg width="13.5" height="13.5" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="4.5" cy="7" r="1.15" fill="#2563eb" stroke="none" />
                                <circle cx="4.5" cy="12" r="1.15" fill="#2563eb" stroke="none" />
                                <circle cx="4.5" cy="17" r="1.15" fill="#2563eb" stroke="none" />
                                <path d="M8.5 7H19.5M8.5 12H19.5M8.5 17H19.5" />
                            </svg>
                            <span>Evaluasi Lainnya</span>
                        </h2>

                        <div class="flex flex-col gap-[3px] flex-1">
                            @forelse ($others as $row)
                                @php
                                    $rowName = data_get($row, 'candidate_name', 'Kandidat');
                                    $rowProject = data_get($row, 'project_title', '-');
                                    $rowRating = data_get($row, 'evaluation.rating') ?? data_get($row, 'rating');
                                    $rowDone = (bool) data_get($row, 'is_completed', false);
                                    $rowAgreement = data_get($row, 'agreement');
                                    $rowInitials = collect(explode(' ', trim($rowName)))
                                        ->filter()->take(2)
                                        ->map(fn ($p) => strtoupper(mb_substr($p, 0, 1)))
                                        ->implode('');
                                @endphp
                                <a href="{{ $rowAgreement ? route('umkm.kesepakatan.evaluasi.create', $rowAgreement) : '#' }}"
                                   class="flex items-start gap-[8px] px-2 py-[6px] rounded-lg hover:bg-slate-50 transition">
                                    <div class="w-[24px] h-[24px] rounded-[7px] bg-[#eff6ff] text-[#2563EB] text-[10px] font-bold flex items-center justify-center shrink-0 mt-[1px]">
                                        {{ $rowInitials ?: 'KL' }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-1.5">
                                            <span class="text-[11px] font-semibold text-[#0F172A] truncate">{{ $rowName }}</span>
                                            @if ($rowRating)
                                                <span class="inline-flex items-center gap-[3px] text-[10.5px] font-semibold text-slate-700 shrink-0">
                                                    <svg width="11.5" height="11.5" viewBox="0 0 24 24" fill="#f59e0b" aria-hidden="true">
                                                        <path d="M12 2.6c.45 0 .87.25 1.08.66l2.38 4.82 5.32.77c.45.07.82.38.96.81.14.43.02.9-.3 1.21l-3.85 3.75.91 5.3c.08.45-.11.9-.48 1.16-.37.27-.86.3-1.26.09L12 18.3l-4.76 2.5c-.4.21-.89.18-1.26-.09-.37-.26-.56-.71-.48-1.16l.91-5.3-3.85-3.75c-.32-.31-.44-.78-.3-1.21.14-.43.51-.74.96-.81l5.32-.77 2.38-4.82c.21-.41.63-.66 1.08-.66z" />
                                                    </svg>
                                                    <span>{{ $rowRating }}</span>
                                                </span>
                                            @elseif ($rowDone)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-medium bg-[#f4fdf7] text-[#16a34a] border border-[#bbf7d0] shrink-0">Selesai</span>
                                            @else
                                                <span class="px-[6px] py-[1.5px] rounded-[6px] text-[9.5px] font-medium bg-slate-100 text-slate-600 shrink-0">Belum selesai</span>
                                            @endif
                                        </div>
                                        <div class="text-[9.5px] text-slate-500 truncate mt-[1px]">{{ $rowProject }}</div>
                                    </div>
                                </a>
                            @empty
                                <p class="text-[11px] text-slate-500 py-1.5">Belum ada evaluasi lainnya.</p>
                            @endforelse
                        </div>
                    </aside>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
(function () {
    const select = document.getElementById('rating');
    const label = document.getElementById('rating-label-text');
    const buttons = document.querySelectorAll('.star-btn');
    if (!select || !buttons.length) return;

    const labels = {1: 'Sangat kurang', 2: 'Kurang', 3: 'Cukup', 4: 'Baik', 5: 'Sangat baik'};

    function sync(val) {
        const num = parseInt(val, 10) || 0;
        buttons.forEach((btn) => {
            const star = parseInt(btn.dataset.star, 10);
            btn.classList.toggle('text-[#f59e0b]', num >= star);
            btn.classList.toggle('text-[#cbd5e1]', num < star);
        });
        if (label) {
            label.textContent = num > 0 ? `${num} · ${labels[num] ?? ''}` : 'Pilih rating 1–5';
        }
    }

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            select.value = btn.dataset.star;
            sync(btn.dataset.star);
        });
    });

    select.addEventListener('change', () => sync(select.value));
    sync(select.value);
})();
</script>
</body>
</html>