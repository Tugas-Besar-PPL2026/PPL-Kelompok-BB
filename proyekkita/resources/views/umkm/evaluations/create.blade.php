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
    $businessName = $umkmProfile->business_name ?? (Auth::user()->name ?? 'UMKM');
    $initials = collect(explode(' ', trim($businessName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $initials = $initials !== '' ? $initials : 'UM';

    $candidateDisplayName = $candidateName ?? ($candidate->name ?? 'Kandidat');
    $candidateInitials = collect(explode(' ', trim($candidateDisplayName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $candidateInitials = $candidateInitials !== '' ? $candidateInitials : 'KN';

    $statusValue = $agreement->status instanceof \BackedEnum
        ? $agreement->status->value
        : (string) $agreement->status;

    $ratingLabels = [
        1 => 'Sangat kurang',
        2 => 'Kurang',
        3 => 'Cukup',
        4 => 'Baik',
        5 => 'Sangat baik',
    ];
    $selectedRating = (int) old('rating', 0);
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

        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-blue-100 text-[#2563EB] font-semibold text-xs flex items-center justify-center">
                {{ $initials }}
            </div>
            <div class="hidden sm:block leading-tight">
                <div class="text-sm font-semibold text-slate-800">{{ $businessName }}</div>
                <div class="text-xs text-slate-500">UMKM</div>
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
                            ✓ Terverifikasi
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
                        <span>☆</span>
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
                    <div class="mb-6 p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 flex items-start gap-3">
                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">✓</span>
                        <div class="text-sm">
                            <div class="font-semibold text-emerald-900">Kesepakatan selesai</div>
                            <p class="text-emerald-800/90 mt-0.5">
                                Kesepakatan proyek telah selesai ({{ ucfirst($statusValue) }}). Evaluasi sekarang dapat diberikan.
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
                                        {{ $project->title ?? 'Proyek UMKM' }} · KSP-{{ str_pad((string) $agreement->id, 3, '0', STR_PAD_LEFT) }}
                                    </p>
                                </div>
                            </div>

                            <span class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold {{ $isCompleted ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                <span>⚑</span>
                                <span>{{ $isCompleted ? 'Selesai' : ucfirst($statusValue) }}</span>
                            </span>
                        </div>

                        <div class="bg-white rounded-xl border border-slate-200 p-6">
                            <div class="flex items-center gap-2 mb-5">
                                <span class="text-[#2563EB] text-lg">☆</span>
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
                                            <span class="text-slate-500">· {{ $ratingLabels[$existingEvaluation->rating] ?? '' }}</span>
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

                                        <div class="flex items-center gap-4 flex-wrap">
                                            <div class="flex items-center gap-1.5" id="star-rating-buttons">
                                                @for ($i = 1; $i <= 5; $i++)
                                                    <button type="button"
                                                            data-star="{{ $i }}"
                                                            class="star-btn text-3xl leading-none transition focus:outline-none {{ $selectedRating >= $i ? 'text-amber-400' : 'text-slate-300 hover:text-amber-300' }}"
                                                            aria-label="Pilih {{ $i }} bintang">
                                                        ★
                                                    </button>
                                                @endfor
                                            </div>

                                            <span id="rating-label-text" class="text-sm font-semibold text-slate-800">
                                                @if ($selectedRating > 0)
                                                    {{ $selectedRating }} · {{ $ratingLabels[$selectedRating] ?? '' }}
                                                @else
                                                    Pilih rating 1–5
                                                @endif
                                            </span>
                                        </div>

                                        <select id="rating" name="rating" dusk="input-rating"
                                                class="mt-2.5 w-full sm:w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-[#2563EB] focus:ring-2 focus:ring-blue-100">
                                            <option value="">-- Pilih Rating (1–5) --</option>
                                            @for ($i = 1; $i <= 5; $i++)
                                                <option value="{{ $i }}" @selected($selectedRating === $i)>
                                                    {{ $i }} · {{ $ratingLabels[$i] }}
                                                </option>
                                            @endfor
                                        </select>
                                        <p class="text-xs text-slate-400 mt-1">Skala 1–5.</p>
                                    </div>

                                    <div>
                                        <label for="comment" class="block text-sm font-semibold text-slate-800 mb-2">
                                            Komentar
                                        </label>
                                        <textarea id="comment" name="comment" dusk="input-comment" rows="4"
                                                  class="w-full rounded-xl border border-slate-300 bg-white p-3.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#2563EB] focus:ring-2 focus:ring-blue-100"
                                                  placeholder="Tuliskan penilaian kinerja kandidat secara objektif dan konstruktif...">{{ old('comment') }}</textarea>
                                        <p class="text-xs text-slate-400 mt-1">Opsional pada tampilan, ditampilkan bersama rating.</p>
                                    </div>

                                    <div class="p-3.5 rounded-xl bg-amber-50/80 border border-amber-200 flex items-start gap-2.5 text-xs text-amber-900">
                                        <span class="text-amber-600 font-bold text-sm leading-none mt-0.5">⚠</span>
                                        <span>Evaluasi hanya dapat diberikan satu kali untuk setiap kesepakatan dan tidak dapat diubah atau dihapus setelah dikirim.</span>
                                    </div>

                                    <div class="pt-2 flex justify-end">
                                        <button type="submit" dusk="btn-submit-evaluation"
                                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-semibold shadow-sm transition">
                                            <span>➤</span>
                                            <span>Kirim Evaluasi</span>
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="bg-white rounded-xl border border-slate-200 p-5">
                        <div class="flex items-center gap-2 mb-4">
                            <span class="text-[#2563EB] font-bold">☰</span>
                            <h2 class="text-base font-bold text-slate-900">Evaluasi Lainnya</h2>
                        </div>

                        @if (! empty($otherEvaluations) && count($otherEvaluations) > 0)
                            <div class="space-y-3">
                                @foreach ($otherEvaluations as $item)
                                    @php
                                        $itemInitials = collect(explode(' ', trim($item['candidate_name'])))
                                            ->filter()
                                            ->take(2)
                                            ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
                                            ->implode('');
                                        $itemInitials = $itemInitials !== '' ? $itemInitials : 'KN';
                                    @endphp
                                    <a href="{{ route('umkm.kesepakatan.evaluasi.create', $item['agreement']) }}"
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

                                            @if ($item['rating'])
                                                <div class="shrink-0 text-xs font-bold text-slate-800 flex items-center gap-1">
                                                    <span class="text-amber-400">★</span>
                                                    <span>{{ $item['rating'] }}</span>
                                                </div>
                                            @elseif (! $item['is_completed'])
                                                <span class="shrink-0 px-2 py-0.5 rounded bg-slate-100 text-slate-500 text-[11px] font-medium">
                                                    Belum selesai
                                                </span>
                                            @endif
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <p class="text-xs text-slate-500">Belum ada kesepakatan lain untuk dievaluasi.</p>
                        @endif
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