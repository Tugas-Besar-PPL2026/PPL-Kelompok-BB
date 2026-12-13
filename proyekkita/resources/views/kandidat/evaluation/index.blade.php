<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat &amp; Evaluasi - ProyekKita</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#f8fafc] text-slate-900 antialiased">
    @php
        $candidateName = $user->name ?? 'maddie elordi';
        $initials = collect(explode(' ', trim($candidateName)))
            ->filter()
            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
            ->take(2)
            ->implode('') ?: 'ME';
    @endphp

    <!-- Top Bar -->
    <header class="bg-white border-b border-slate-200/90 sticky top-0 z-20">
        <div class="max-w-[1440px] mx-auto px-5 h-16 flex items-center justify-between">
            <a href="{{ route('kandidat.evaluasi.index') }}" class="flex items-center gap-2.5 text-xl font-bold tracking-tight text-blue-600">
                <span class="w-8 h-8 rounded-lg bg-blue-600 text-white inline-flex items-center justify-center text-sm font-bold shadow-xs">
                    PK
                </span>
                <span>ProyekKita</span>
            </a>

            <div class="flex items-center gap-4">
                <button type="button" class="relative p-2 text-slate-500 hover:text-slate-700 rounded-lg" aria-label="Notifikasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0h6z" />
                    </svg>
                    <span class="absolute top-1 right-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-500 text-white text-[10px] font-semibold inline-flex items-center justify-center">
                        2
                    </span>
                </button>

                <div class="flex items-center gap-2.5 pl-2 border-l border-slate-200">
                    <div class="w-8 h-8 rounded-full bg-blue-50 border border-blue-200 text-blue-700 text-xs font-bold flex items-center justify-center">
                        {{ $initials }}
                    </div>
                    <div class="text-left leading-tight">
                        <div class="text-xs font-semibold text-slate-800">{{ $candidateName }}</div>
                        <div class="text-[11px] text-slate-400">
                            Kandidat · {{ $user->candidateProfile->university ?? 'Telkom University' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 py-6 grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Sidebar Kiri -->
        <aside class="lg:col-span-3 xl:col-span-2 bg-white rounded-xl border border-slate-200/90 p-3.5 h-fit flex flex-col justify-between min-h-[560px]">
            <div class="space-y-4">
                <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-50/80 border border-slate-100">
                    <div class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 text-xs font-bold flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-slate-800 truncate">{{ $candidateName }}</div>
                        <div class="text-[11px] text-slate-400">Kandidat</div>
                    </div>
                </div>

                <nav class="space-y-1 text-[13px]">
                    @if (Route::has('kandidat.profil.edit'))
                        <a href="{{ route('kandidat.profil.edit') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-600 hover:bg-slate-50 transition">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <span>Profil &amp; Portofolio</span>
                        </a>
                    @else
                        <span class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-600">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <span>Profil &amp; Portofolio</span>
                        </span>
                    @endif

                    @if (Route::has('kandidat.proyek.index'))
                        <a href="{{ route('kandidat.proyek.index') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-600 hover:bg-slate-50 transition">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <span>Eksplor Proyek</span>
                        </a>
                    @else
                        <span class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-600">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <span>Eksplor Proyek</span>
                        </span>
                    @endif

                    @if (Route::has('kandidat.lamaran.index'))
                        <a href="{{ route('kandidat.lamaran.index') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-lg text-slate-600 hover:bg-slate-50 transition">
                            <span class="flex items-center gap-2.5">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span>Lamaran Saya</span>
                            </span>
                            <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-blue-50 text-blue-600">2</span>
                        </a>
                    @else
                        <span class="flex items-center justify-between px-3 py-2 rounded-lg text-slate-600">
                            <span class="flex items-center gap-2.5">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span>Lamaran Saya</span>
                            </span>
                            <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-blue-50 text-blue-600">2</span>
                        </span>
                    @endif

                    @if (Route::has('kandidat.kesepakatan.index'))
                        <a href="{{ route('kandidat.kesepakatan.index') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-600 hover:bg-slate-50 transition">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            <span>Kesepakatan &amp; Progres</span>
                        </a>
                    @else
                        <span class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-600">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            <span>Kesepakatan &amp; Progres</span>
                        </span>
                    @endif

                    <span class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-600">
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                        <span>Pembayaran</span>
                    </span>

                    <a href="{{ route('kandidat.evaluasi.index') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium bg-blue-600 text-white shadow-xs">
                        <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                        </svg>
                        <span>Riwayat &amp; Evaluasi</span>
                    </a>

                    <span class="flex items-center justify-between px-3 py-2 rounded-lg text-slate-600">
                        <span class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0h6z" />
                            </svg>
                            <span>Notifikasi</span>
                        </span>
                        <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-rose-50 text-rose-600">2</span>
                    </span>
                </nav>
            </div>

            <div class="pt-4 mt-4 border-t border-slate-100">
                <span class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] text-rose-600 font-medium">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span>Keluar</span>
                </span>
            </div>
        </aside>

        <!-- Konten Utama -->
        <main class="lg:col-span-9 xl:col-span-10 space-y-6">
            <div>
                <h1 class="text-[26px] font-bold tracking-tight text-slate-900">Riwayat &amp; Evaluasi</h1>
                <p class="text-sm text-slate-500 mt-0.5">
                    Kelola evaluasi untuk kesepakatan proyek yang telah selesai bersama UMKM mitra.
                </p>
            </div>

            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Bagian 1: Kesepakatan Selesai yang Menunggu Evaluasi --}}
            <section class="bg-white rounded-xl border border-slate-200/90 p-6 space-y-4">
                <div>
                    <h2 class="text-[15px] font-semibold text-slate-900">Menunggu Evaluasi</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Kesepakatan berstatus selesai yang belum kamu beri penilaian.</p>
                </div>

                @forelse ($completedAgreements ?? [] as $item)
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border border-slate-200/90 rounded-xl p-4">
                        <div>
                            <div class="text-xs font-medium text-blue-600">{{ $item->code }}</div>
                            <div class="font-semibold text-slate-900">{{ $item->project_title }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">UMKM: {{ $item->umkm_name }}</div>
                        </div>
                        <a href="{{ route('kandidat.kesepakatan.evaluasi.create', $item->id) }}"
                           class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-xs sm:text-sm font-medium text-white hover:bg-blue-700 transition">
                            Beri Evaluasi
                        </a>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Tidak ada kesepakatan selesai yang menunggu evaluasi.</p>
                @endforelse
            </section>

            {{-- Bagian 2: Riwayat Evaluasi yang Sudah Dikirim --}}
            <section class="bg-white rounded-xl border border-slate-200/90 p-6 space-y-4">
                <div>
                    <h2 class="text-[15px] font-semibold text-slate-900">Riwayat Evaluasi Terkirim</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar evaluasi UMKM yang sudah kamu kirimkan (bersifat permanen).</p>
                </div>

                @forelse ($evaluations as $evaluation)
                    @php
                        $project = optional(optional($evaluation->agreement)->application)->project;
                        $umkmName = $project->umkm_name
                            ?? optional($project->umkmProfile)->business_name
                            ?? optional($project->umkmProfile)->name
                            ?? optional($project->umkm)->name
                            ?? optional($evaluation->reviewee)->name
                            ?? 'UMKM Mitra';
                    @endphp
                    <div class="border-b border-slate-100 last:border-b-0 py-4 first:pt-0 last:pb-0">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <a href="{{ route('kandidat.kesepakatan.evaluasi.create', $evaluation->agreement_id) }}"
                                   class="font-semibold text-blue-600 hover:underline">
                                    {{ $project->title ?? ('Kesepakatan #' . $evaluation->agreement_id) }}
                                </a>
                                <div class="text-xs text-slate-500 mt-0.5">UMKM: {{ $umkmName }}</div>
                            </div>
                            <span class="text-sm font-semibold text-amber-500 shrink-0">
                                ★ {{ $evaluation->rating }} / 5
                            </span>
                        </div>
                        @if ($evaluation->comment)
                            <p class="mt-2 text-sm text-slate-600">{{ $evaluation->comment }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada evaluasi UMKM yang dikirimkan.</p>
                @endforelse
            </section>
        </main>
    </div>
</body>
</html>