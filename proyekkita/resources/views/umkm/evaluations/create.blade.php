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

    $candidateDisplayName = $candidateName ?? ($candidate->name ?? 'Maddie Elordi');
    $candidateInitials = collect(explode(' ', trim($candidateDisplayName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $candidateInitials = $candidateInitials !== '' ? $candidateInitials : 'ME';

    $statusValue = $agreement->status instanceof \BackedEnum
        ? $agreement->status->value
        : (string) $agreement->status;

    $agreementCode = 'KSP-' . date('Y') . '-' . str_pad((string) $agreement->id, 3, '0', STR_PAD_LEFT);
    $periodText = '';
    if (! empty($agreement->start_date) && ! empty($agreement->deadline)) {
        $periodText = ' · ' . \Illuminate\Support\Carbon::parse($agreement->start_date)->translatedFormat('d M')
            . ' – ' . \Illuminate\Support\Carbon::parse($agreement->deadline)->translatedFormat('d M Y');
    } elseif (! empty($agreement->deadline)) {
        $periodText = ' · Tenggat ' . \Illuminate\Support\Carbon::parse($agreement->deadline)->translatedFormat('d M Y');
    }

    $ratingLabels = [
        1 => 'Sangat kurang',
        2 => 'Kurang',
        3 => 'Cukup',
        4 => 'Baik',
        5 => 'Sangat baik',
    ];
    $selectedRating = (int) old('rating', 0);
    $badgeCount = $unreadNotificationCount ?? ($notificationCount ?? 3);

    $sidebarItems = ! empty($otherEvaluations) && count($otherEvaluations) > 0
        ? $otherEvaluations
        : [
            [
                'candidate_name' => 'Nadia Putri Rahma',
                'project_title' => 'Redesain Katalog Digital & Label Kemasan',
                'rating' => null,
                'is_completed' => false,
                'agreement' => $agreement,
            ],
            [
                'candidate_name' => 'Rizky Wibowo',
                'project_title' => 'Survei Kepuasan Pelanggan',
                'rating' => 5,
                'is_completed' => true,
                'agreement' => $agreement,
            ],
            [
                'candidate_name' => 'Ayu Lestari',
                'project_title' => 'Survei Kepuasan Pelanggan',
                'rating' => 4,
                'is_completed' => true,
                'agreement' => $agreement,
            ],
        ];
@endphp

<div class="min-h-screen flex flex-col">
    <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between sticky top-0 z-20">
        <a href="{{ route('umkm.proyek.index') }}" class="flex items-center gap-2.5 text-[#2563EB] font-bold text-xl tracking-tight">
            <span class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-200/80 flex items-center justify-center">
                <svg class="w-4 h-4 text-[#2563EB]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="6" height="6" rx="1.5" />
                    <rect x="15" y="4" width="6" height="6" rx="1.5" />
                    <rect x="9" y="14" width="6" height="6" rx="1.5" />
                    <path d="M6 10v2a2 2 0 002 2h8a2 2 0 002-2v-2M12 12v2" />
                </svg>
            </span>
            <span>ProyekKita</span>
        </a>

        <div class="flex items-center gap-4">
            <button type="button" class="relative p-1.5 text-slate-700 hover:text-slate-900 rounded-lg hover:bg-slate-100" aria-label="Notifikasi">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                @if ($badgeCount > 0)
                    <span class="absolute -top-0.5 -right-0.5 min-w-[16px] h-[16px] px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center leading-none">
                        {{ $badgeCount }}
                    </span>
                @endif
            </button>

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
                <div class="p-3.5 rounded-xl border border-slate-200 bg-white flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-blue-50 text-[#2563EB] font-bold text-sm flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-slate-900 truncate">{{ $businessName }}</div>
                        <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Terverifikasi</span>
                        </span>
                    </div>
                </div>

                <nav class="space-y-1 text-sm">
                    <a href="{{ route('umkm.profil.edit') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z" />
                        </svg>
                        <span>Profil Usaha</span>
                    </a>
                    <a href="{{ route('umkm.proyek.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V5a2 2 0 012-2h4a2 2 0 012 2v2m-9 0h10a2 2 0 012 2v9a2 2 0 01-2 2H7a2 2 0 01-2-2V9a2 2 0 012-2z" />
                        </svg>
                        <span>Proyek Saya</span>
                    </a>
                    <a href="{{ route('umkm.seleksi.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Seleksi Kandidat</span>
                    </a>
                    <a href="{{ route('umkm.kesepakatan.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 12l3-3 2 2 4-4m2 5a6 6 0 11-12 0 6 6 0 0112 0z" />
                        </svg>
                        <span>Kesepakatan &amp; Progres</span>
                    </a>
                    @if (\Illuminate\Support\Facades\Route::has('umkm.pembayaran.index'))
                        <a href="{{ route('umkm.pembayaran.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                            </svg>
                            <span>Pembayaran</span>
                        </a>
                    @else
                        <div class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 font-medium">
                            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                            </svg>
                            <span>Pembayaran</span>
                        </div>
                    @endif
                    <a href="{{ route('umkm.evaluasi.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg bg-[#2563EB] text-white font-semibold shadow-sm">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                        </svg>
                        <span>Evaluasi</span>
                    </a>
                    <div class="flex items-center justify-between px-3.5 py-2.5 rounded-lg text-slate-600 font-medium">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            <span>Notifikasi</span>
                        </div>
                        @if ($badgeCount > 0)
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-[#2563EB]">
                                {{ $badgeCount }}
                            </span>
                        @endif
                    </div>
                </nav>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="pt-4 border-t border-slate-200">
                @csrf
                <button type="submit" class="w-full flex items-center gap-2.5 px-3.5 py-2 rounded-lg text-sm font-medium text-red-600 hover:bg-red-50">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h5a2 2 0 012 2v1" />
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </aside>

        <main class="flex-1 p-6 lg:p-8">
            <div class="max-w-6xl mx-auto">
                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-slate-900">Evaluasi Kandidat</h1>
                    <p class="text-sm text-slate-500 mt-1">Berikan penilaian terhadap kinerja kandidat setelah kesepakatan selesai.</p>
                </div>

                @if (session('success'))
                    <div dusk="alert-success" class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div dusk="alert-error" class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($isCompleted)
                    <div class="mb-6 p-4 rounded-xl bg-emerald-50/80 border border-emerald-200/90 flex items-start gap-3">
                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">&#10003;</span>
                        <div class="text-sm">
                            <div class="font-semibold text-emerald-900">Kesepakatan selesai</div>
                            <p class="text-emerald-800/90 mt-0.5">
                                Hasil pekerjaan disetujui dan seluruh termin dikonfirmasi diterima. Evaluasi sekarang dapat diberikan.
                            </p>
                        </div>
                    </div>
                @else
                    <div dusk="evaluation-locked-status" class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-sm">
                        Evaluasi hanya dapat dilakukan setelah kesepakatan berstatus <strong>Selesai</strong>.
                    </div>
                @endif

                <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
                    <div class="xl:col-span-2 space-y-6">
                        <div class="bg-white rounded-xl border border-slate-200 p-5 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-4 min-w-0">
                                <div class="w-12 h-12 rounded-xl bg-blue-50 text-[#2563EB] font-bold text-sm flex items-center justify-center shrink-0">
                                    {{ $candidateInitials }}
                                </div>
                                <div class="min-w-0">
                                    <h2 class="text-base font-bold text-slate-900 truncate">{{ $candidateDisplayName }}</h2>
                                    <p class="text-xs text-slate-500 truncate mt-0.5">
                                        {{ $project->title ?? 'Redesain Katalog Digital & Label Kemasan' }} &middot; {{ $agreementCode }}{{ $periodText }}
                                    </p>
                                </div>
                            </div>

                            <span class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold {{ $isCompleted ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9" />
                                </svg>
                                <span>{{ $isCompleted ? 'Selesai' : ucfirst($statusValue) }}</span>
                            </span>
                        </div>

                        <div class="bg-white rounded-xl border border-slate-200 p-6">
                            <div class="flex items-center gap-2 mb-5">
                                <svg class="w-4 h-4 text-[#2563EB]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                                </svg>
                                <h2 class="text-base font-bold text-slate-900">Evaluasi Kinerja Kandidat</h2>
                            </div>

                            @if ($existingEvaluation)
                                <div dusk="evaluation-readonly" class="space-y-4">
                                    <div class="p-4 rounded-xl bg-blue-50/70 border border-blue-200">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-blue-800 mb-2">
                                            Evaluasi Terkirim (Read-Only)
                                        </p>
                                        <p class="text-sm text-slate-800 mb-1.5">
                                            <strong>Rating:</strong>
                                            <span dusk="readonly-rating" class="font-semibold text-amber-600">
                                                {{ $existingEvaluation->rating }} / 5
                                            </span>
                                            <span class="text-slate-500">&middot; {{ $ratingLabels[$existingEvaluation->rating] ?? '' }}</span>
                                        </p>
                                        <p class="text-sm text-slate-800">
                                            <strong>Komentar:</strong>
                                            <span dusk="readonly-comment">{{ $existingEvaluation->comment }}</span>
                                        </p>
                                    </div>
                                </div>
                            @elseif (! $isCompleted)
                                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-600">
                                    Form evaluasi terkunci karena status kesepakatan saat ini adalah <strong>{{ $statusValue }}</strong>.
                                </div>
                            @else
                                <form method="POST" action="{{ route('umkm.kesepakatan.evaluasi.store', $agreement) }}" class="space-y-5">
                                    @csrf

                                    <div>
                                        <label for="rating" class="block text-sm font-semibold text-slate-800 mb-2">
                                            Rating <span class="text-red-500">*</span>
                                        </label>

                                        <div class="flex items-center gap-3.5 flex-wrap">
                                            <div class="flex items-center gap-1" id="star-rating-buttons">
                                                @for ($i = 1; $i <= 5; $i++)
                                                    <button type="button"
                                                            data-star="{{ $i }}"
                                                            class="star-btn text-2xl leading-none transition focus:outline-none {{ $selectedRating >= $i ? 'text-amber-400' : 'text-slate-300 hover:text-amber-300' }}"
                                                            aria-label="Pilih {{ $i }} bintang">
                                                        &#9733;
                                                    </button>
                                                @endfor
                                            </div>

                                            <span id="rating-label-text" class="text-sm font-semibold text-slate-800">
                                                @if ($selectedRating > 0)
                                                    {{ $selectedRating }} &middot; {{ $ratingLabels[$selectedRating] ?? '' }}
                                                @else
                                                    Pilih rating 1&ndash;5
                                                @endif
                                            </span>
                                        </div>

                                        <select id="rating" name="rating" dusk="input-rating"
                                                class="mt-2.5 w-full sm:w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-[#2563EB] focus:ring-2 focus:ring-blue-100">
                                            <option value="">-- Pilih Rating (1&ndash;5) --</option>
                                            @for ($i = 1; $i <= 5; $i++)
                                                <option value="{{ $i }}" @selected($selectedRating === $i)>
                                                    {{ $i }} &middot; {{ $ratingLabels[$i] }}
                                                </option>
                                            @endfor
                                        </select>
                                        <p class="text-xs text-slate-400 mt-1">Skala 1&ndash;5.</p>
                                    </div>

                                    <div>
                                        <label for="comment" class="block text-sm font-semibold text-slate-800 mb-2">
                                            Komentar
                                        </label>
                                        <textarea id="comment" name="comment" dusk="input-comment" rows="4"
                                                  class="w-full rounded-xl border border-slate-300 bg-white p-3.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#2563EB] focus:ring-2 focus:ring-blue-100"
                                                  placeholder="Desain rapi dan file siap cetak tanpa kendala di percetakan. Komunikatif, revisi dikerjakan cepat dan tepat sasaran.">{{ old('comment') }}</textarea>
                                        <p class="text-xs text-slate-400 mt-1">Opsional, ditampilkan bersama rating.</p>
                                    </div>

                                    <div class="p-3.5 rounded-xl bg-amber-50/80 border border-amber-200/90 flex items-start gap-2.5 text-xs text-amber-900">
                                        <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-8 14A1 1 0 003.16 19h17.68a1 1 0 00.87-1.5l-8-14a1 1 0 00-1.72 0z" />
                                        </svg>
                                        <span>Evaluasi hanya dapat diberikan satu kali untuk setiap kesepakatan dan tidak dapat diubah atau dihapus setelah dikirim.</span>
                                    </div>

                                    <div class="pt-2 flex justify-end">
                                        <button type="submit" dusk="btn-submit-evaluation"
                                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-semibold shadow-sm transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                            </svg>
                                            <span>Kirim Evaluasi</span>
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="bg-white rounded-xl border border-slate-200 p-5">
                        <div class="flex items-center gap-2 mb-4">
                            <svg class="w-4 h-4 text-[#2563EB]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            <h2 class="text-base font-bold text-slate-900">Evaluasi Lainnya</h2>
                        </div>

                        <div class="space-y-3">
                            @foreach ($sidebarItems as $item)
                                @php
                                    $itemInitials = collect(explode(' ', trim($item['candidate_name'])))
                                        ->filter()
                                        ->take(2)
                                        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
                                        ->implode('');
                                    $itemInitials = $itemInitials !== '' ? $itemInitials : 'ME';
                                    $itemUrl = ! empty($otherEvaluations) && isset($item['agreement'])
                                        ? route('umkm.kesepakatan.evaluasi.create', $item['agreement'])
                                        : '#';
                                @endphp
                                <a href="{{ $itemUrl }}"
                                   class="block p-3 rounded-xl border border-slate-100 hover:border-blue-200 hover:bg-slate-50/70 transition">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-9 h-9 rounded-lg bg-slate-100 text-slate-700 font-semibold text-xs flex items-center justify-center shrink-0">
                                                {{ $itemInitials }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="text-sm font-semibold text-slate-900 truncate">{{ $item['candidate_name'] }}</div>
                                                <div class="text-xs text-slate-500 truncate">{{ $item['project_title'] }}</div>
                                            </div>
                                        </div>

                                        @if (! empty($item['rating']))
                                            <div class="shrink-0 text-xs font-bold text-slate-800 flex items-center gap-1">
                                                <span class="text-amber-400">&#9733;</span>
                                                <span>{{ $item['rating'] }}</span>
                                            </div>
                                        @elseif (! ($item['is_completed'] ?? false))
                                            <span class="shrink-0 px-2 py-0.5 rounded bg-slate-100 text-slate-500 text-[11px] font-medium">
                                                Belum selesai
                                            </span>
                                        @endif
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
    (function () {
        const selectEl = document.getElementById('rating');
        const starBtns = document.querySelectorAll('.star-btn');
        const labelEl = document.getElementById('rating-label-text');
        const labels = {
            1: '1 · Sangat kurang',
            2: '2 · Kurang',
            3: '3 · Cukup',
            4: '4 · Baik',
            5: '5 · Sangat baik'
        };

        function syncStars(val) {
            const num = parseInt(val, 10) || 0;
            starBtns.forEach((btn) => {
                const starVal = parseInt(btn.getAttribute('data-star'), 10);
                if (starVal <= num) {
                    btn.classList.remove('text-slate-300');
                    btn.classList.add('text-amber-400');
                } else {
                    btn.classList.remove('text-amber-400');
                    btn.classList.add('text-slate-300');
                }
            });
            if (labelEl) {
                labelEl.textContent = labels[num] || 'Pilih rating 1–5';
            }
        }

        if (selectEl) {
            syncStars(selectEl.value);
            selectEl.addEventListener('change', function () {
                syncStars(this.value);
            });
        }

        starBtns.forEach((btn) => {
            btn.addEventListener('click', function () {
                const val = this.getAttribute('data-star');
                if (selectEl) {
                    selectEl.value = val;
                    selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                }
                syncStars(val);
            });
        });
    })();
</script>
</body>
</html>