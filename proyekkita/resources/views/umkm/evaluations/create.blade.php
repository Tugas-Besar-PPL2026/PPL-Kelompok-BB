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

    $others = collect($otherEvaluations ?? [])->filter(
        fn ($row) => (data_get($row, 'agreement.id')) !== ($agreement->id ?? null)
    );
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
            <a href="{{ \Illuminate\Support\Facades\Route::has('notifikasi.index') ? route('notifikasi.index') : '#' }}"
               class="relative p-1.5 text-slate-700 hover:text-slate-900 rounded-lg hover:bg-slate-100" aria-label="Notifikasi">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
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
                        <span>Profil Usaha</span>
                    </a>
                    <a href="{{ route('umkm.proyek.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <span>Proyek Saya</span>
                    </a>
                    <a href="{{ route('umkm.seleksi.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                        <span>Seleksi Kandidat</span>
                    </a>
                    <a href="{{ route('umkm.kesepakatan.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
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
                        <a href="{{ route('umkm.pembayaran.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                            <span>Pembayaran</span>
                        </a>
                    @endif
                    <a href="{{ route('umkm.evaluasi.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg bg-[#2563EB] text-white font-semibold shadow-sm">
                        <span>&#9734;</span>
                        <span>Evaluasi</span>
                    </a>
                    @if (\Illuminate\Support\Facades\Route::has('notifikasi.index'))
                        <a href="{{ route('notifikasi.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium">
                            <span>Notifikasi</span>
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
                                        {{ $project->title ?? $project->name ?? '-' }} &middot; {{ $agreementCode }}{{ $periodText }}
                                    </p>
                                </div>
                            </div>

                            <span class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold {{ $isCompleted ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                <span>{{ $isCompleted ? 'Selesai' : ucfirst($statusValue) }}</span>
                            </span>
                        </div>

                        <div class="bg-white rounded-xl border border-slate-200 p-6">
                            <div class="flex items-center gap-2 mb-5">
                                <span class="text-[#2563EB] font-bold">&#9734;</span>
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
                                        <textarea id="comment" name="comment" dusk="input-comment" rows="3" maxlength="1000"
                                                  placeholder="Tulis komentar Anda..."
                                                  class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-[#2563EB] focus:ring-2 focus:ring-blue-100">{{ old('comment') }}</textarea>
                                        <p class="text-xs text-slate-400 mt-1.5">Opsional, ditampilkan bersama rating.</p>
                                    </div>

                                    <div class="p-4 rounded-xl bg-amber-50/90 border border-amber-200 flex items-start gap-2.5 text-xs text-amber-900">
                                        <span class="font-bold shrink-0">&#9888;</span>
                                        <span>Evaluasi hanya dapat diberikan satu kali untuk setiap kesepakatan dan tidak dapat diubah atau dihapus setelah dikirim.</span>
                                    </div>

                                    <div class="flex justify-end pt-1">
                                        <button type="submit" dusk="btn-submit-evaluation"
                                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-white text-sm font-semibold shadow-sm transition">
                                            <span>Kirim Evaluasi</span>
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="bg-white rounded-xl border border-slate-200 p-5">
                        <h2 class="text-base font-bold text-slate-900 mb-3">Evaluasi Lainnya</h2>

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
                               class="flex items-center gap-3 py-3 {{ ! $loop->first ? 'border-t border-slate-100' : '' }} hover:bg-slate-50 rounded-lg px-1.5">
                                <div class="w-8 h-8 rounded-lg bg-blue-50 text-[#2563EB] text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ $rowInitials ?: 'KL' }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-semibold text-slate-900 truncate">{{ $rowName }}</div>
                                    <div class="text-[11px] text-slate-500 truncate">{{ $rowProject }}</div>
                                </div>
                                @if ($rowRating)
                                    <span class="text-xs font-semibold text-slate-800 shrink-0">&#9733; {{ $rowRating }}</span>
                                @elseif ($rowDone)
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">Selesai</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-600 shrink-0">Belum selesai</span>
                                @endif
                            </a>
                        @empty
                            <p class="text-xs text-slate-500 py-3">Belum ada evaluasi lainnya.</p>
                        @endforelse
                    </div>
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
            btn.classList.toggle('text-amber-400', num >= star);
            btn.classList.toggle('text-slate-300', num < star);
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