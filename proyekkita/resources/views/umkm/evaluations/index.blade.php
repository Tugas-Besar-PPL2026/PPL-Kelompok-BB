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
        <aside id="sidebar-nav" class="w-[264px] bg-white border-r border-slate-200 hidden lg:flex flex-col justify-between px-4 py-5 shrink-0">
            <div class="space-y-5">
                <div class="p-3 rounded-xl border border-slate-200/80 bg-white flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-[#EFF6FF] text-[#2563EB] font-bold text-xs flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-[13.5px] font-bold text-slate-900 leading-snug truncate">{{ $businessName }}</div>
                        <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-[#DCFCE7]/80 text-[#15803D] border border-[#BBF7D0]">
                            <svg class="w-3 h-3 text-[#16A34A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.2 2.2 4.8-5" />
                            </svg>
                            <span>Terverifikasi</span>
                        </span>
                    </div>
                </div>

                <nav class="space-y-1 text-[14px]">
                    <a href="{{ route('umkm.profil.edit') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-[18px] h-[18px] text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10l1.5-5h15L21 10M4.5 10v9.5h15V10M9.5 19.5v-5h5v5" />
                        </svg>
                        <span>Profil Usaha</span>
                    </a>
                    <a href="{{ route('umkm.proyek.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-[18px] h-[18px] text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 7V5a1.5 1.5 0 011.5-1.5h3A1.5 1.5 0 0115 5v2M4 8.5h16v9.5a2 2 0 01-2 2H6a2 2 0 01-2-2v-9.5z" />
                        </svg>
                        <span>Proyek Saya</span>
                    </a>
                    <a href="{{ route('umkm.seleksi.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-[18px] h-[18px] text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zm13 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" />
                        </svg>
                        <span>Seleksi Kandidat</span>
                    </a>
                    <a href="{{ route('umkm.kesepakatan.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <svg class="w-[18px] h-[18px] text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="m11 17 2 2a1 1 0 1 0 3-3" />
                            <path d="m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-.88.88a1 1 0 1 1-3-3l2.81-2.81a5.79 5.79 0 0 1 7.06-.87l.47.28a2 2 0 0 0 1.42.25L21 4" />
                            <path d="m21 3 1 11h-2" />
                            <path d="M3 3 2 14l6.5 6.5a1 1 0 1 0 3-3" />
                            <path d="M3 4h8" />
                        </svg>
                        <span>Kesepakatan &amp; Progres</span>
                    </a>
                    @if (\Illuminate\Support\Facades\Route::has('umkm.pembayaran.index'))
                        <a href="{{ route('umkm.pembayaran.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-slate-100 hover:text-slate-900 font-medium">
                            <svg class="w-[18px] h-[18px] text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <rect x="3" y="5" width="18" height="14" rx="2" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h3" />
                            </svg>
                            <span>Pembayaran</span>
                        </a>
                    @else
                        <div class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-500 font-medium">
                            <svg class="w-[18px] h-[18px] text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <rect x="3" y="5" width="18" height="14" rx="2" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h3" />
                            </svg>
                            <span>Pembayaran</span>
                        </div>
                    @endif
                    <a href="{{ route('umkm.evaluasi.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-[#2563EB] text-white font-semibold shadow-sm">
                        <svg class="w-[18px] h-[18px] text-white shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                        </svg>
                        <span>Evaluasi</span>
                    </a>
                    @if (\Illuminate\Support\Facades\Route::has('notifikasi.index'))
                        <a href="{{ route('notifikasi.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-slate-100 hover:text-slate-900 font-medium">
                            <span class="flex items-center gap-3">
                                <svg class="w-[18px] h-[18px] text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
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
                            <span class="flex items-center gap-3">
                                <svg class="w-[18px] h-[18px] text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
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
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4" />
                        <path d="M16 17l5-5-5-5" />
                        <path d="M21 12H9" />
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </aside>

        <main class="flex-1 px-7 py-5">
            <div class="max-w-[1060px] space-y-3">
                <div>
                    <h1 class="text-[22px] font-bold text-slate-900 tracking-tight leading-tight">Evaluasi Kandidat</h1>
                    <p class="text-[13px] text-slate-500 mt-0.5">Berikan penilaian terhadap kinerja kandidat setelah kesepakatan selesai.</p>
                </div>

                @if ($items->isEmpty())
                    @php $active = $previewCandidates['maddie']; @endphp

                    <div id="preview-toast" class="hidden px-4 py-2 rounded-lg bg-blue-50 border border-blue-200 text-xs font-medium text-blue-900">
                        Ini mode pratinjau (belum ada kesepakatan di database). Buka <a href="{{ route('umkm.kesepakatan.index') }}" class="underline font-semibold">Kesepakatan &amp; Progres</a> untuk mengirim evaluasi asli.
                    </div>

                    <div id="preview-error" class="hidden px-4 py-2 rounded-lg bg-red-50 border border-red-200 text-xs font-medium text-red-700">
                        Rating wajib dipilih (skala 1&ndash;5) sebelum mengirim evaluasi.
                    </div>

                    <div class="px-4 py-2.5 rounded-lg bg-[#F0FDF4] border border-[#BBF7D0] flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-[#16A34A] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.2 2.2 4.8-5" />
                        </svg>
                        <div class="text-[12px] leading-snug text-[#166534]">
                            <span class="font-bold text-[#14532D] mr-1">Kesepakatan selesai</span>
                            <span>
                                Hasil pekerjaan disetujui dan seluruh termin dikonfirmasi diterima. Evaluasi sekarang dapat diberikan.
                                <a href="{{ route('umkm.kesepakatan.index') }}" class="font-semibold text-[#15803D] underline hover:text-[#14532D] ml-1">
                                    Lihat Kesepakatan
                                </a>
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                        <div class="lg:col-span-8 space-y-3">
                            <div class="bg-white rounded-lg border border-slate-200/90 px-4 py-3 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div id="active-initials" class="w-9 h-9 rounded-md bg-[#EFF6FF] text-[#2563EB] font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ $active['initials'] }}
                                    </div>
                                    <div class="min-w-0">
                                        <h2 id="active-name" class="text-[13.5px] font-bold text-slate-900 truncate">{{ $active['name'] }}</h2>
                                        <p id="active-meta" class="text-[11px] text-slate-500 truncate mt-0.5">
                                            {{ $active['project'] }} &middot; {{ $active['code'] }} &middot; {{ $active['period'] }}
                                        </p>
                                    </div>
                                </div>

                                <span id="active-status"
                                      class="shrink-0 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0] select-none">
                                    @if ($active['completed'])
                                        <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="12" cy="12" r="9" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.2 2.2 4.8-5" />
                                        </svg>
                                    @endif
                                    <span>{{ $active['status'] }}</span>
                                </span>
                            </div>

                            <div class="bg-white rounded-lg border border-slate-200/90 p-4 space-y-3">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[#2563EB] text-sm leading-none">&#9734;</span>
                                    <h2 class="text-[13.5px] font-bold text-slate-900">Evaluasi Kinerja Kandidat</h2>
                                </div>

                                <div>
                                    <label class="block text-[11.5px] font-semibold text-slate-800 mb-1">
                                        Rating <span class="text-red-500">*</span>
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <div id="preview-stars" class="flex items-center gap-0.5 leading-none">
                                            @for ($i = 1; $i <= 5; $i++)
                                                <button type="button" data-star="{{ $i }}" dusk="star-{{ $i }}"
                                                        class="preview-star text-[22px] text-amber-400 hover:scale-105 transition cursor-pointer focus:outline-none"
                                                        aria-label="{{ $i }} bintang">&#9733;</button>
                                            @endfor
                                        </div>
                                        <span id="preview-rating-label" class="text-[11.5px] font-semibold text-slate-800">
                                            {{ $active['rating'] }} &middot; {{ $active['rating_label'] }}
                                        </span>
                                    </div>
                                    <p class="text-[10.5px] text-slate-400 mt-0.5">Skala 1&ndash;5.</p>
                                </div>

                                <div>
                                    <label for="preview-comment" class="block text-[11.5px] font-semibold text-slate-800 mb-1">Komentar</label>
                                    <textarea id="preview-comment" dusk="comment-input" rows="3" spellcheck="false"
                                              class="w-full min-h-[76px] rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12px] leading-relaxed text-slate-700 focus:border-[#2563EB] focus:outline-none">{{ $active['comment'] }}</textarea>
                                    <p class="text-[10.5px] text-slate-400 mt-0.5">Opsional, ditampilkan bersama rating.</p>
                                </div>

                                <div class="px-3 py-2 rounded-lg bg-[#FFFBEB] border border-[#FDE68A] flex items-center gap-2 text-[11px] text-[#92400E] leading-snug">
                                    <svg class="w-3.5 h-3.5 text-[#D97706] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                                    </svg>
                                    <span>Evaluasi hanya dapat diberikan satu kali untuk setiap kesepakatan dan tidak dapat diubah atau dihapus setelah dikirim.</span>
                                </div>

                                <div class="flex justify-end pt-0.5">
                                    <button type="button" id="preview-submit-btn" dusk="btn-submit-evaluation"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-white text-[12px] font-semibold shadow-sm transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M3.4 20.6l17.9-7.7c.8-.3.8-1.5 0-1.8L3.4 3.4c-.7-.3-1.5.3-1.3 1.1l1.7 6.1c.1.4.4.7.8.8l8.9 1.1-8.9 1.1c-.4.1-.7.4-.8.8l-1.7 6.1c-.2.8.6 1.4 1.3 1.3z" />
                                        </svg>
                                        <span>Kirim Evaluasi</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-4 bg-white rounded-lg border border-slate-200/90 p-3.5">
                            <div class="flex items-center gap-2 mb-2.5">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" />
                                </svg>
                                <h2 class="text-[12.5px] font-bold text-slate-900">Evaluasi Lainnya</h2>
                            </div>

                            <div id="preview-others-list" class="space-y-1">
                                @foreach ($previewOthers as $key)
                                    @php $row = $previewCandidates[$key]; @endphp
                                    <button type="button"
                                            data-preview-key="{{ $key }}"
                                            class="preview-other-item w-full text-left flex items-start gap-2.5 py-2 px-2 rounded-lg border transition cursor-pointer {{ $key === 'maddie' ? 'bg-[#EFF6FF]/70 border-[#BFDBFE]' : 'border-transparent hover:bg-slate-50' }}">
                                        <div class="w-7 h-7 rounded-md bg-[#EFF6FF] text-[#2563EB] text-[11px] font-bold flex items-center justify-center shrink-0 mt-0.5">
                                            {{ $row['initials'] }}
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-1.5">
                                                <span class="text-[12px] font-semibold text-slate-900 truncate">{{ $row['name'] }}</span>
                                                @if ($row['completed'])
                                                    <span class="text-[11px] font-semibold text-amber-500 shrink-0 select-none">&#9733; <span class="text-slate-700">{{ $row['rating'] }}</span></span>
                                                @else
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-600 shrink-0 select-none">
                                                        Belum selesai
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="text-[10.5px] text-slate-500 leading-snug mt-0.5 truncate">{{ $row['project'] }}</div>
                                        </div>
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
    let currentRating = candidates[activeKey]?.rating ?? 5;

    const stars = document.querySelectorAll('.preview-star');
    const label = document.getElementById('preview-rating-label');
    const comment = document.getElementById('preview-comment');
    const submitBtn = document.getElementById('preview-submit-btn');
    const toast = document.getElementById('preview-toast');
    const errorBox = document.getElementById('preview-error');
    const othersList = document.getElementById('preview-others-list');
    const labels = {1: 'Sangat kurang', 2: 'Kurang', 3: 'Cukup', 4: 'Baik', 5: 'Sangat baik'};

    function setRating(val) {
        const parsed = parseInt(val, 10);
        currentRating = Number.isNaN(parsed) ? 0 : Math.min(5, Math.max(0, parsed));
        stars.forEach((s) => {
            const n = parseInt(s.dataset.star, 10);
            s.classList.toggle('text-amber-400', currentRating > 0 && n <= currentRating);
            s.classList.toggle('text-slate-300', currentRating === 0 || n > currentRating);
        });
        if (label) {
            label.textContent = currentRating > 0
                ? `${currentRating} · ${labels[currentRating] ?? ''}`
                : 'Belum dipilih';
        }
        if (errorBox && currentRating > 0) {
            errorBox.classList.add('hidden');
        }
    }

    function renderOthersList() {
        if (!othersList) return;
        othersList.innerHTML = otherOrder.filter((k) => candidates[k]).map((key) => {
            const row = candidates[key];
            const isActive = key === activeKey;
            const activeClass = isActive
                ? 'bg-[#EFF6FF]/70 border-[#BFDBFE]'
                : 'border-transparent hover:bg-slate-50';
            const badge = row.completed
                ? `<span class="text-[11px] font-semibold text-amber-500 shrink-0 select-none">&#9733; <span class="text-slate-700">${row.rating}</span></span>`
                : `<span class="px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-600 shrink-0 select-none">Belum selesai</span>`;

            return `
                <button type="button"
                        data-preview-key="${key}"
                        class="preview-other-item w-full text-left flex items-start gap-2.5 py-2 px-2 rounded-lg border transition cursor-pointer ${activeClass}">
                    <div class="w-7 h-7 rounded-md bg-[#EFF6FF] text-[#2563EB] text-[11px] font-bold flex items-center justify-center shrink-0 mt-0.5">
                        ${row.initials}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="text-[12px] font-semibold text-slate-900 truncate">${row.name}</span>
                            ${badge}
                        </div>
                        <div class="text-[10.5px] text-slate-500 leading-snug mt-0.5 truncate">${row.project}</div>
                    </div>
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
            statusEl.innerHTML = c.completed
                ? '<svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9" /><path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.2 2.2 4.8-5" /></svg><span>Selesai</span>'
                : '<span>Belum selesai</span>';
            statusEl.className = c.completed
                ? 'shrink-0 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0] select-none'
                : 'shrink-0 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600 border border-slate-200 select-none';
        }
        if (comment) comment.value = c.comment;
        setRating(c.rating);
        renderOthersList();
    }

    stars.forEach((btn) => {
        btn.addEventListener('click', () => setRating(btn.dataset.star));
    });

    renderOthersList();

    if (submitBtn) {
        submitBtn.addEventListener('click', () => {
            if (currentRating < 1) {
                if (errorBox) {
                    errorBox.classList.remove('hidden');
                    errorBox.scrollIntoView({behavior: 'smooth', block: 'nearest'});
                }
                return;
            }
            if (errorBox) errorBox.classList.add('hidden');
            if (toast) {
                toast.classList.remove('hidden');
                toast.scrollIntoView({behavior: 'smooth', block: 'nearest'});
            }
        });
    }
})();
</script>
</body>
</html>