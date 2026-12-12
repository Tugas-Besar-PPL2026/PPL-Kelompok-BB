<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluasi UMKM - ProyekKita</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#f8fafc] text-slate-900 antialiased">
    @php
        $ratingLabels = [
            1 => 'Sangat kurang',
            2 => 'Kurang',
            3 => 'Cukup',
            4 => 'Baik',
            5 => 'Sangat baik',
        ];
        $selectedRating = (int) old('rating', $existingEvaluation->rating ?? 5);
        $commentValue = old('comment', $existingEvaluation->comment ?? '');
        $candidateName = $user->name ?? 'maddie elordi';
        $initials = collect(explode(' ', trim($candidateName)))
            ->filter()
            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
            ->take(2)
            ->implode('') ?: 'ME';
        $umkmName = $agreement->umkm_name ?? 'Kopi Nusantara';
        $umkmInitials = collect(explode(' ', trim($umkmName)))
            ->filter()
            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
            ->take(2)
            ->implode('') ?: 'KN';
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
                    <span class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-600">
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span>Profil &amp; Portofolio</span>
                    </span>

                    <span class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-600">
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span>Eksplor Proyek</span>
                    </span>

                    <span class="flex items-center justify-between px-3 py-2 rounded-lg text-slate-600">
                        <span class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Lamaran Saya</span>
                        </span>
                        <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-blue-50 text-blue-600">2</span>
                    </span>

                    <a href="{{ route('kandidat.kesepakatan.index') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-600 hover:bg-slate-50 transition">
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        <span>Kesepakatan &amp; Progres</span>
                    </a>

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
        <main class="lg:col-span-9 xl:col-span-10 space-y-5">
            <div>
                <h1 class="text-[26px] font-bold tracking-tight text-slate-900">Evaluasi UMKM</h1>
                <p class="text-sm text-slate-500 mt-0.5">Berikan penilaian terhadap UMKM setelah kesepakatan selesai.</p>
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

            @if ($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Banner Kesepakatan Selesai -->
            <div class="rounded-xl border border-emerald-200/90 bg-emerald-50/70 px-4 py-3.5 flex items-start gap-3">
                <span class="w-5 h-5 rounded-full border border-emerald-600 text-emerald-700 inline-flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">
                    ✓
                </span>
                <div>
                    <div class="text-sm font-semibold text-emerald-950">Kesepakatan selesai</div>
                    <p class="text-xs sm:text-[13px] text-emerald-800/90 mt-0.5">
                        Hasil pekerjaan disetujui (30 Nov 2026) dan seluruh termin dikonfirmasi diterima (1 Des 2026). Evaluasi sekarang dapat diberikan.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
                <div class="xl:col-span-8 space-y-5">
                    <!-- Kartu Informasi UMKM & Kesepakatan -->
                    <div class="bg-white rounded-xl border border-slate-200/90 p-5 flex items-start justify-between gap-4">
                        <div class="flex items-start gap-3.5">
                            <div class="w-11 h-11 rounded-lg bg-slate-100 text-slate-700 font-bold text-sm flex items-center justify-center shrink-0">
                                {{ $umkmInitials }}
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-[15px] font-semibold text-slate-900">
                                        {{ $umkmName }}
                                    </h2>
                                    <span class="inline-flex items-center gap-1 text-[11px] px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 font-medium">
                                        <span>✓</span>
                                        <span>UMKM Terverifikasi</span>
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">
                                    {{ $agreement->project_title ?? 'Redesain Katalog Digital & Label Kemasan' }}
                                    · {{ $agreement->code ?? ('KSP-2026-' . str_pad((string) ($agreement->id ?? 18), 3, '0', STR_PAD_LEFT)) }}
                                    · 10 Nov – 1 Des 2026
                                </p>
                            </div>
                        </div>

                        <span class="inline-flex items-center gap-1.5 text-xs font-medium px-3 py-1 rounded-full bg-slate-100 text-slate-700 shrink-0">
                            <span class="text-[11px]">⚑</span>
                            <span>Selesai</span>
                        </span>
                    </div>

                    <!-- Form Evaluasi UMKM -->
                    <div class="bg-white rounded-xl border border-slate-200/90 p-6">
                        <div class="flex items-center gap-2 mb-4">
                            <span class="text-blue-600 text-base">☆</span>
                            <h2 class="text-[15px] font-semibold text-slate-900">Evaluasi UMKM</h2>
                        </div>

                        <form method="POST" action="{{ route('kandidat.kesepakatan.evaluasi.store', $agreement->id) }}" class="space-y-5">
                            @csrf

                            <div>
                                <label class="block text-xs font-semibold text-slate-800 mb-2">
                                    Rating <span class="text-rose-500">*</span>
                                </label>
                                <div id="rating-stars" class="flex flex-wrap items-center gap-1.5">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <label data-star-value="{{ $i }}"
                                               class="star-option inline-flex items-center cursor-pointer select-none px-0.5 {{ $isReadOnly ? 'pointer-events-none opacity-80' : '' }}">
                                            <input
                                                type="radio"
                                                name="rating"
                                                value="{{ $i }}"
                                                class="sr-only"
                                                {{ $selectedRating === $i ? 'checked' : '' }}
                                                {{ $isReadOnly ? 'disabled' : '' }}
                                            >
                                            <span class="star-icon text-[26px] leading-none transition-colors {{ $i <= $selectedRating ? 'text-amber-400' : 'text-slate-300' }}">★</span>
                                        </label>
                                    @endfor
                                    <span id="rating-label" class="text-sm font-bold text-slate-900 ml-2">
                                        {{ $selectedRating }} - {{ $ratingLabels[$selectedRating] ?? '' }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1.5">Skala 1–5.</p>
                            </div>

                            <div>
                                <label for="comment" class="block text-xs font-semibold text-slate-800 mb-1.5">
                                    Komentar
                                </label>
                                <textarea
                                    id="comment"
                                    name="comment"
                                    rows="4"
                                    placeholder="Brief jelas sejak awal, umpan balik revisi spesifik, dan pembayaran setiap termin tepat waktu."
                                    class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none disabled:bg-slate-100"
                                    {{ $isReadOnly ? 'disabled' : '' }}
                                >{{ $commentValue }}</textarea>
                                <p class="text-[11px] text-slate-400 mt-1">Opsional, ditampilkan bersama rating.</p>
                            </div>

                            <div class="rounded-lg border border-amber-200/90 bg-amber-50/80 px-3.5 py-3 flex items-start gap-2.5 text-xs text-amber-900">
                                <span class="text-amber-600 font-bold text-sm leading-none mt-0.5 shrink-0">⚠</span>
                                <span>
                                    Evaluasi hanya dapat diberikan satu kali untuk setiap kesepakatan dan tidak dapat diubah atau dihapus setelah dikirim.
                                </span>
                            </div>

                            <div class="flex justify-end pt-1">
                                @if (! $isReadOnly)
                                    <button
                                        type="submit"
                                        class="inline-flex items-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-medium px-5 py-2.5 shadow-xs cursor-pointer transition"
                                    >
                                        <span>➤</span>
                                        <span>Kirim Evaluasi</span>
                                    </button>
                                @else
                                    <span class="inline-flex items-center rounded-lg bg-slate-100 text-slate-600 text-xs sm:text-sm font-medium px-4 py-2">
                                        Evaluasi Sudah Terkirim
                                    </span>
                                @endif
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Panel Samping Kanan -->
                <div class="xl:col-span-4">
                    <div class="bg-white rounded-xl border border-slate-200/90 p-5 space-y-4">
                        <div class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full border border-blue-500 text-blue-600 inline-flex items-center justify-center text-xs font-bold">
                                i
                            </span>
                            <h3 class="text-sm font-semibold text-slate-900">Untuk Apa Evaluasi Ini?</h3>
                        </div>

                        <p class="text-xs text-slate-500 leading-relaxed">
                            Rating Anda membentuk rata-rata penilaian yang ditampilkan pada profil {{ $umkmName }} dan dapat dilihat kandidat lain sebelum melamar.
                        </p>

                        <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-4">
                            <div class="text-[11px] text-slate-500">Rata-rata saat ini</div>
                            <div class="mt-2 flex items-center gap-2 flex-wrap">
                                <span class="text-amber-400 text-sm tracking-tight">★★★★★</span>
                                <span class="text-sm font-bold text-slate-900">
                                    {{ number_format((float) ($averageRating ?? 4.7), 1, ',', '.') }}
                                </span>
                                <span class="text-xs text-slate-500">
                                    dari {{ (int) ($totalEvaluations ?? 6) }} evaluasi
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        const labels = @json($ratingLabels);
        const labelEl = document.getElementById('rating-label');
        const options = document.querySelectorAll('.star-option');

        function renderStars(activeValue) {
            options.forEach((opt) => {
                const val = Number(opt.dataset.starValue);
                const icon = opt.querySelector('.star-icon');
                if (icon) {
                    icon.classList.toggle('text-amber-400', val <= activeValue);
                    icon.classList.toggle('text-slate-300', val > activeValue);
                }
            });
            if (labelEl && labels[activeValue]) {
                labelEl.textContent = `${activeValue} - ${labels[activeValue]}`;
            }
        }

        document.querySelectorAll('input[name="rating"]').forEach((radio) => {
            radio.addEventListener('change', (e) => {
                renderStars(Number(e.target.value));
            });
        });
    </script>
</body>
</html>