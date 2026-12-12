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
@endphp

<div class="min-h-screen flex flex-col">
    <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between sticky top-0 z-20">
        <a href="{{ route('umkm.proyek.index') }}" class="flex items-center gap-2.5 text-[#2563EB] font-bold text-xl tracking-tight">
            <span class="w-8 h-8 rounded-lg bg-blue-50 border border-blue-200 flex items-center justify-center">
                <svg class="w-5 h-5 text-[#2563EB]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10m-10 6h7" />
                </svg>
            </span>
            <span>ProyekKita</span>
        </a>

        <div class="flex items-center gap-4">
            <button type="button" class="relative p-1.5 text-slate-600 hover:text-slate-900 rounded-lg hover:bg-slate-100" aria-label="Notifikasi">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
            </button>

            <div class="flex items-center gap-3">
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
                <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-blue-100 text-[#2563EB] font-bold text-sm flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-slate-900 truncate">{{ $businessName }}</div>
                        <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                            &#10003; Terverifikasi
                        </span>
                    </div>
                </div>

                <nav class="space-y-1 text-sm">
                    <a href="{{ route('umkm.profil.edit') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <span>Profil Usaha</span>
                    </a>
                    <a href="{{ route('umkm.proyek.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <span>Proyek Saya</span>
                    </a>
                    <a href="{{ route('umkm.seleksi.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <span>Seleksi Kandidat</span>
                    </a>
                    <a href="{{ route('umkm.kesepakatan.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <span>Kesepakatan &amp; Progres</span>
                    </a>
                    <a href="{{ route('umkm.evaluasi.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg bg-[#2563EB] text-white font-semibold shadow-sm">
                        <span>&#9734;</span>
                        <span>Evaluasi</span>
                    </a>
                </nav>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="pt-4 border-t border-slate-200">
                @csrf
                <button type="submit" class="w-full flex items-center gap-2.5 px-3.5 py-2 rounded-lg text-sm font-medium text-red-600 hover:bg-red-50">
                    <span>Keluar</span>
                </button>
            </form>
        </aside>

        <main class="flex-1 p-6 lg:p-8">
            <div class="max-w-5xl mx-auto">
                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-slate-900">Evaluasi Kandidat</h1>
                    <p class="text-sm text-slate-500 mt-1">Berikan penilaian terhadap kinerja kandidat setelah kesepakatan selesai.</p>
                </div>

                @if ($items->isEmpty())
                    <div class="bg-white rounded-xl border border-slate-200 p-8 text-center">
                        <p class="text-sm text-slate-600 mb-4">Belum ada data kesepakatan proyek untuk dievaluasi.</p>
                        <a href="{{ route('umkm.kesepakatan.index') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-blue-700">
                            Lihat Kesepakatan
                        </a>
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
</body>
</html>