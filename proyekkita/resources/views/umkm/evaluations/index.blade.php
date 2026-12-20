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

    $badgeCount = $unreadNotificationCount ?? ($notificationCount ?? 3);

    $previewCandidates = [
        'maddie' => [
            'initials' => 'ME',
            'name' => 'Maddie Elordi',
            'project' => 'Redesain Katalog Digital & Label Kemasan',
            'code' => 'KSP-2026-001',
            'period' => '10 Nov – 1 Des 2026',
            'status' => 'Selesai',
            'completed' => true,
            'rating' => 5,
            'rating_label' => 'Sangat baik',
            'comment' => 'Desain rapi dan file siap cetak tanpa kendala di percetakan. Komunikatif, revisi dikerjakan cepat dan tepat sasaran.',
        ],
        'nadia' => [
            'initials' => 'NP',
            'name' => 'Nadia Putri Rahma',
            'project' => 'Redesain Katalog Digital & Label Kemasan',
            'code' => 'KSP-2026-002',
            'period' => '15 Nov – 10 Des 2026',
            'status' => 'Belum selesai',
            'completed' => false,
            'rating' => 4,
            'rating_label' => 'Baik',
            'comment' => 'Draft katalog sudah terlihat bagus, menunggu finalisasi beberapa halaman sebelum evaluasi dikirim.',
        ],
        'rizky' => [
            'initials' => 'RW',
            'name' => 'Rizky Wibowo',
            'project' => 'Survei Kepuasan Pelanggan',
            'code' => 'KSP-2026-003',
            'period' => '1 Nov – 25 Nov 2026',
            'status' => 'Selesai',
            'completed' => true,
            'rating' => 5,
            'rating_label' => 'Sangat baik',
            'comment' => 'Rekap responden dan insight survei sangat membantu untuk menentukan menu favorit.',
        ],
        'ayu' => [
            'initials' => 'AL',
            'name' => 'Ayu Lestari',
            'project' => 'Survei Kepuasan Pelanggan',
            'code' => 'KSP-2026-004',
            'period' => '2 Nov – 27 Nov 2026',
            'status' => 'Selesai',
            'completed' => true,
            'rating' => 4,
            'rating_label' => 'Baik',
            'comment' => 'Analisis data rapi dan tepat waktu, hanya perlu sedikit penyesuaian di bagian grafik.',
        ],
    ];

    $previewOthers = ['maddie', 'nadia', 'rizky', 'ayu'];
@endphp

<div class="min-h-screen flex flex-col">
    <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between sticky top-0 z-20">
        <div class="flex items-center gap-3">
            <button type="button" id="mobile-menu-btn"
                    class="lg:hidden p-1.5 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <a href="{{ route('umkm.proyek.index') }}" class="flex items-center gap-2.5 text-[#2563EB] font-bold text-xl tracking-tight">
                <svg class="w-6 h-6 text-[#2563EB] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <rect x="9" y="3" width="6" height="5.5" rx="1.2" />
                    <rect x="3" y="15.5" width="6" height="5.5" rx="1.2" />
                    <rect x="15" y="15.5" width="6" height="5.5" rx="1.2" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.5v3.5M6 15.5V12h12v3.5" />
                </svg>
                <span>ProyekKita</span>
            </a>
        </div>

        <div class="flex items-center gap-4">
            <a href="{{ \Illuminate\Support\Facades\Route::has('notifikasi.index') ? route('notifikasi.index') : '#' }}"
               class="relative p-1.5 text-slate-600 hover:text-slate-900 rounded-lg hover:bg-slate-100" aria-label="Notifikasi">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                @if ($badgeCount > 0)
                    <span class="absolute -top-0.5 -right-0.5 min-w-[16px] h-[16px] px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center leading-none">
                        {{ $badgeCount }}
                    </span>
                @endif
            </a>

            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-[#DBEAFE] text-[#2563EB] font-semibold text-xs flex items-center justify-center">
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
        <aside id="sidebar-nav" class="w-[272px] bg-white border-r border-slate-200 hidden lg:flex flex-col justify-between px-4 py-5 shrink-0">
            <div class="space-y-5">
                <div class="p-3.5 rounded-2xl border border-slate-200/90 bg-white flex items-center gap-3 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                    <div class="w-11 h-11 rounded-xl bg-[#EFF6FF] text-[#2563EB] font-bold text-sm flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-[14px] font-bold text-slate-900 leading-snug break-words">{{ $businessName }}</div>
                        <span class="inline-flex items-center gap-1 mt-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#DCFCE7]/70 text-[#15803D] border border-[#BBF7D0]">
                            <svg class="w-3.5 h-3.5 text-[#16A34A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.2 2.2 4.8-5" />
                            </svg>
                            <span>Terverifikasi</span>
                        </span>
                    </div>
                </div>

                <nav class="space-y-1 text-[14.5px]">
                    <a href="{{ route('umkm.profil.edit') }}" class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-[19px] h-[19px] text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10l1.5-5h15L21 10M4.5 10v9.5h15V10M9.5 19.5v-5h5v5" />
                        </svg>
                        <span>Profil Usaha</span>
                    </a>
                    <a href="{{ route('umkm.proyek.index') }}" class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-[19px] h-[19px] text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 7V5a1.5 1.5 0 011.5-1.5h3A1.5 1.5 0 0115 5v2M4 8.5h16v9.5a2 2 0 01-2 2H6a2 2 0 01-2-2v-9.5z" />
                        </svg>
                        <span>Proyek Saya</span>
                    </a>
                    <a href="{{ route('umkm.seleksi.index') }}" class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-[19px] h-[19px] text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zm13 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" />
                        </svg>
                        <span>Seleksi Kandidat</span>
                    </a>
                    <a href="{{ route('umkm.kesepakatan.index') }}" class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-[19px] h-[19px] text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                            <path d="M11 17l-2.5 2.5a1.5 1.5 0 01-2.12 0l-2.88-2.88a1.5 1.5 0 010-2.12L8 9.5" />
                            <path d="M13 7l2.5-2.5a1.5 1.5 0 012.12 0l2.88 2.88a1.5 1.5 0 010 2.12L16 14.5" />
                            <path d="M8.5 12.5l3 3a1.4 1.4 0 002 0l3.5-3.5" />
                            <path d="M6.5 10.5l3-3a1.4 1.4 0 012 0l1.5 1.5" />
                        </svg>
                        <span>Kesepakatan &amp; Progres</span>
                    </a>
                    @if (\Illuminate\Support\Facades\Route::has('umkm.pembayaran.index'))
                        <a href="{{ route('umkm.pembayaran.index') }}" class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-slate-100 hover:text-slate-900 font-medium">
                            <svg class="w-[19px] h-[19px] text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.5 7.5A2.5 2.5 0 016 5h12a2.5 2.5 0 012.5 2.5v9A2.5 2.5 0 0118 19H6a2.5 2.5 0 01-2.5-2.5v-9zm13.5 4.5h3.5" />
                            </svg>
                            <span>Pembayaran</span>
                        </a>
                    @else
                        <div class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-slate-500 font-medium">
                            <svg class="w-[19px] h-[19px] text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.5 7.5A2.5 2.5 0 016 5h12a2.5 2.5 0 012.5 2.5v9A2.5 2.5 0 0118 19H6a2.5 2.5 0 01-2.5-2.5v-9zm13.5 4.5h3.5" />
                            </svg>
                            <span>Pembayaran</span>
                        </div>
                    @endif
                    <a href="{{ route('umkm.evaluasi.index') }}" class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl bg-[#2563EB] text-white font-semibold shadow-sm">
                        <svg class="w-[19px] h-[19px] text-white shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                        </svg>
                        <span>Evaluasi</span>
                    </a>
                    @if (\Illuminate\Support\Facades\Route::has('notifikasi.index'))
                        <a href="{{ route('notifikasi.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-slate-100 hover:text-slate-900 font-medium">
                            <span class="flex items-center gap-3.5">
                                <svg class="w-[19px] h-[19px] text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                                <span>Notifikasi</span>
                            </span>
                            @if ($badgeCount > 0)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#EFF6FF] text-[#2563EB]">{{ $badgeCount }}</span>
                            @endif
                        </a>
                    @else
                        <div class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-slate-500 font-medium">
                            <span class="flex items-center gap-3.5">
                                <svg class="w-[19px] h-[19px] text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                                <span>Notifikasi</span>
                            </span>
                            @if ($badgeCount > 0)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#EFF6FF] text-[#2563EB]">{{ $badgeCount }}</span>
                            @endif
                        </div>
                    @endif
                </nav>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="pt-4 border-t border-slate-200">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium text-red-600 hover:bg-red-50">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h5a2 2 0 012 2v1" />
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </aside>

        <main class="flex-1 p-6">
            <div class="max-w-6xl">
                <div class="mb-4">
                    <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Evaluasi Kandidat</h1>
                    <p class="text-sm text-slate-500 mt-0.5">Berikan penilaian terhadap kinerja kandidat setelah kesepakatan selesai.</p>
                </div>

                @if ($items->isEmpty())
                    @php $active = $previewCandidates['maddie']; @endphp

                    <div id="preview-toast" class="hidden mb-4 px-4 py-2.5 rounded-xl bg-blue-50 border border-blue-200 text-xs font-medium text-blue-900">
                        Ini mode pratinjau (belum ada kesepakatan di database). Buka <a href="{{ route('umkm.kesepakatan.index') }}" class="underline font-semibold">Kesepakatan &amp; Progres</a> untuk mengirim evaluasi asli.
                    </div>

                    <div class="mb-5 px-5 py-4 rounded-xl bg-[#ECFDF5] border border-[#6EE7B7] flex items-start gap-3.5">
                        <span class="w-6 h-6 rounded-full bg-[#10B981] text-white text-sm font-bold flex items-center justify-center shrink-0 mt-0.5">&#10003;</span>
                        <div class="text-sm leading-relaxed">
                            <div class="font-bold text-[#064E3B] text-[15px]">Kesepakatan selesai</div>
                            <p class="text-[#065F46] mt-0.5 font-medium">
                                Hasil pekerjaan disetujui dan seluruh termin dikonfirmasi diterima. Evaluasi sekarang dapat diberikan.
                                <a href="{{ route('umkm.kesepakatan.index') }}" class="ml-1.5 font-bold text-[#047857] underline hover:text-[#064E3B]">
                                    Lihat Kesepakatan
                                </a>
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-start">
                        <div class="xl:col-span-8 space-y-4">
                            <div class="bg-white rounded-xl border border-slate-200 px-4 py-3.5 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div id="active-initials" class="w-10 h-10 rounded-xl bg-[#EFF6FF] text-[#2563EB] font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ $active['initials'] }}
                                    </div>
                                    <div class="min-w-0">
                                        <h2 id="active-name" class="text-sm font-bold text-slate-900 truncate">{{ $active['name'] }}</h2>
                                        <p id="active-meta" class="text-xs text-slate-500 truncate mt-0.5">
                                            {{ $active['project'] }} &middot; {{ $active['code'] }} &middot; {{ $active['period'] }}
                                        </p>
                                    </div>
                                </div>

                                <span id="active-status"
                                      class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 select-none">
                                    &#9873; {{ $active['status'] }}
                                </span>
                            </div>

                            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
                                <div class="flex items-center gap-2">
                                    <span class="text-[#2563EB] text-sm">&#9734;</span>
                                    <h2 class="text-sm font-bold text-slate-900">Evaluasi Kinerja Kandidat</h2>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">
                                        Rating <span class="text-red-500">*</span>
                                    </label>
                                    <div class="flex items-center gap-3">
                                        <div id="preview-stars" class="flex items-center gap-1.5 leading-none">
                                            @for ($i = 1; $i <= 5; $i++)
                                                <button type="button" data-star="{{ $i }}"
                                                        class="preview-star text-[32px] text-amber-400 hover:scale-105 transition cursor-pointer focus:outline-none"
                                                        aria-label="{{ $i }} bintang">&#9733;</button>
                                            @endfor
                                        </div>
                                        <span id="preview-rating-label" class="text-xs font-semibold text-slate-800">
                                            {{ $active['rating'] }} &middot; {{ $active['rating_label'] }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-400 mt-1">Skala 1&ndash;5.</p>
                                </div>

                                <div>
                                    <label for="preview-comment" class="block text-xs font-semibold text-slate-800 mb-1.5">Komentar</label>
                                    <textarea id="preview-comment" rows="3" spellcheck="false"
                                              class="w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-xs leading-relaxed text-slate-700 focus:bg-white focus:border-[#2563EB] focus:outline-none">{{ $active['comment'] }}</textarea>
                                    <p class="text-[11px] text-slate-400 mt-1">Opsional, ditampilkan bersama rating.</p>
                                </div>

                                <div class="px-3.5 py-2.5 rounded-lg bg-amber-50/80 border border-amber-200/90 flex items-start gap-2 text-[11px] text-amber-900 leading-snug">
                                    <span class="font-bold shrink-0 mt-0.5">&#9888;</span>
                                    <span>Evaluasi hanya dapat diberikan satu kali untuk setiap kesepakatan dan tidak dapat diubah atau dihapus setelah dikirim.</span>
                                </div>

                                <div class="flex justify-end pt-0.5">
                                    <button type="button" id="preview-submit-btn"
                                            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z" />
                                        </svg>
                                        <span>Kirim Evaluasi</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="xl:col-span-4 bg-white rounded-xl border border-slate-200 p-4">
                            <div class="flex items-center gap-2 mb-2">
                                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" />
                                </svg>
                                <h2 class="text-sm font-bold text-slate-900">Evaluasi Lainnya</h2>
                            </div>

                            <div id="preview-others-list" class="space-y-1">
                                @foreach ($previewOthers as $key)
                                    @php $row = $previewCandidates[$key]; @endphp
                                    <button type="button"
                                            data-preview-key="{{ $key }}"
                                            class="preview-other-item w-full text-left flex items-center gap-2.5 py-2 px-2 rounded-lg border transition cursor-pointer {{ $key === 'maddie' ? 'bg-blue-50/70 border-blue-200' : 'border-transparent hover:bg-slate-50/80' }}">
                                        <div class="w-8 h-8 rounded-lg bg-[#EFF6FF] text-[#2563EB] text-xs font-bold flex items-center justify-center shrink-0">
                                            {{ $row['initials'] }}
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-xs font-semibold text-slate-900 truncate">{{ $row['name'] }}</div>
                                            <div class="text-[11px] text-slate-500 truncate">{{ $row['project'] }}</div>
                                        </div>
                                        @if ($row['completed'])
                                            <span class="text-xs font-semibold text-amber-500 shrink-0 select-none">&#9733; <span class="text-slate-700">{{ $row['rating'] }}</span></span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-600 shrink-0 select-none">
                                                Belum selesai
                                            </span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach ($items as $item)
                            <div class="bg-white rounded-xl border border-slate-200 p-4 flex items-center justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="text-base font-bold text-slate-900 truncate">{{ $item['candidate_name'] }}</div>
                                    <div class="text-xs text-slate-500 truncate mt-0.5">
                                        {{ $item['project_title'] }} &middot; KSP-{{ str_pad((string) $item['agreement']->id, 3, '0', STR_PAD_LEFT) }}
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 shrink-0">
                                    @if ($item['evaluation'])
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                            &#9733; {{ $item['evaluation']->rating }} / 5
                                        </span>
                                    @elseif ($item['is_completed'])
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Selesai
                                        </span>
                                    @else
                                        <span class="px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                            Belum selesai
                                        </span>
                                    @endif

                                    <a href="{{ route('umkm.kesepakatan.evaluasi.create', $item['agreement']) }}"
                                       class="px-4 py-2 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-semibold transition">
                                        {{ $item['evaluation'] ? 'Lihat Evaluasi' : 'Evaluasi' }}
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </main>
    </div>
</div>

<script>
(function () {
    const menuBtn = document.getElementById('mobile-menu-btn');
    const sidebar = document.getElementById('sidebar-nav');
    if (menuBtn && sidebar) {
        menuBtn.addEventListener('click', () => {
            sidebar.classList.toggle('hidden');
            sidebar.classList.toggle('fixed');
            sidebar.classList.toggle('inset-y-16');
            sidebar.classList.toggle('left-0');
            sidebar.classList.toggle('z-30');
        });
    }

    const candidates = @json($previewCandidates);
    const otherOrder = @json($previewOthers);
    let activeKey = 'maddie';

    const stars = document.querySelectorAll('.preview-star');
    const label = document.getElementById('preview-rating-label');
    const comment = document.getElementById('preview-comment');
    const submitBtn = document.getElementById('preview-submit-btn');
    const toast = document.getElementById('preview-toast');
    const othersList = document.getElementById('preview-others-list');
    const labels = {1: 'Sangat kurang', 2: 'Kurang', 3: 'Cukup', 4: 'Baik', 5: 'Sangat baik'};

    function setRating(val) {
        const safe = Math.min(5, Math.max(1, parseInt(val, 10) || 5));
        stars.forEach((s) => {
            const n = parseInt(s.dataset.star, 10);
            s.classList.toggle('text-amber-400', n <= safe);
            s.classList.toggle('text-slate-300', n > safe);
        });
        if (label) label.textContent = `${safe} · ${labels[safe] ?? ''}`;
    }

    function renderOthersList() {
        if (!othersList) return;
        othersList.innerHTML = otherOrder.filter((k) => candidates[k]).map((key) => {
            const row = candidates[key];
            const isActive = key === activeKey;
            const activeClass = isActive
                ? 'bg-blue-50/70 border-blue-200'
                : 'border-transparent hover:bg-slate-50/80';
            const badge = row.completed
                ? `<span class="text-xs font-semibold text-amber-500 shrink-0 select-none">&#9733; <span class="text-slate-700">${row.rating}</span></span>`
                : `<span class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-600 shrink-0 select-none">Belum selesai</span>`;

            return `
                <button type="button"
                        data-preview-key="${key}"
                        class="preview-other-item w-full text-left flex items-center gap-2.5 py-2 px-2 rounded-lg border transition cursor-pointer ${activeClass}">
                    <div class="w-8 h-8 rounded-lg bg-[#EFF6FF] text-[#2563EB] text-xs font-bold flex items-center justify-center shrink-0">
                        ${row.initials}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-semibold text-slate-900 truncate">${row.name}</div>
                        <div class="text-[11px] text-slate-500 truncate">${row.project}</div>
                    </div>
                    ${badge}
                </button>
            `;
        }).join('');

        othersList.querySelectorAll('.preview-other-item').forEach((item) => {
            item.addEventListener('click', () => selectCandidate(item.dataset.previewKey));
        });
    }

    function selectCandidate(key) {
        const c = candidates[key];
        if (!c) return;
        activeKey = key;

        const initialsEl = document.getElementById('active-initials');
        const nameEl = document.getElementById('active-name');
        const metaEl = document.getElementById('active-meta');
        const statusEl = document.getElementById('active-status');

        if (initialsEl) initialsEl.textContent = c.initials;
        if (nameEl) nameEl.textContent = c.name;
        if (metaEl) metaEl.textContent = `${c.project} · ${c.code} · ${c.period}`;
        if (statusEl) {
            statusEl.innerHTML = c.completed ? '&#9873; Selesai' : 'Belum selesai';
            statusEl.className = c.completed
                ? 'shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 select-none'
                : 'shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200 select-none';
        }
        if (comment) comment.value = c.comment;
        setRating(c.rating);
        renderOthersList();
    }

    stars.forEach((btn) => {
        btn.addEventListener('click', () => setRating(btn.dataset.star));
    });

    renderOthersList();

    if (submitBtn && toast) {
        submitBtn.addEventListener('click', () => {
            toast.classList.remove('hidden');
            toast.scrollIntoView({behavior: 'smooth', block: 'nearest'});
        });
    }
})();
</script>
</body>
</html>