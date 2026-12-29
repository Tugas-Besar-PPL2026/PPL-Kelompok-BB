@extends('layouts.app')

@section('title', 'Evaluasi UMKM')

@php
    $ratingLabels = [
        1 => 'Sangat kurang',
        2 => 'Kurang',
        3 => 'Cukup',
        4 => 'Baik',
        5 => 'Sangat baik',
    ];

    $agreementModel = $agreement ?? null;
    $isReadOnly = (bool) ($isReadOnly ?? false);
    $selectedRating = (int) old('rating', $existingEvaluation->rating ?? 0);
    $selectedRating = max(0, min(5, $selectedRating));
    $commentValue = old('comment', $existingEvaluation->comment ?? '');

    $umkmName = data_get($agreementModel, 'umkm_name')
        ?? data_get($agreementModel, 'project.umkmProfile.business_name')
        ?? 'Sweet Crumbs Bakery';

    $umkmInitials = collect(preg_split('/\s+/', trim((string) $umkmName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->join('') ?: 'SC';

    $agreementId = data_get($agreementModel, 'id');
    $agreementCode = data_get($agreementModel, 'code')
        ?? ('KSP-' . ($agreementId ?? '1'));
    $projectTitle = data_get($agreementModel, 'project_title')
        ?? data_get($agreementModel, 'project.title')
        ?? 'Redesain Katalog Digital & Label Kemasan';

    $avgRating = (float) (
        $averageRating
        ?? ($avgRating ?? null)
        ?? data_get($agreementModel, 'umkm_rating_avg')
        ?? data_get($agreementModel, 'project.umkmProfile.rating_avg')
        ?? data_get($agreementModel, 'project.umkmProfile.average_rating')
        ?? 0
    );

    $totalEval = (int) (
        $totalEvaluations
        ?? ($evaluationCount ?? null)
        ?? data_get($agreementModel, 'umkm_evaluations_count')
        ?? data_get($agreementModel, 'project.umkmProfile.evaluations_count')
        ?? data_get($agreementModel, 'project.umkmProfile.total_evaluations')
        ?? 0
    );

    $filledStars = (int) round(max(0, min(5, $avgRating)));
@endphp

@push('styles')
<style>
    .ev-wrap { max-width: 1080px; display: flex; flex-direction: column; gap: 14px; }
    .ev-head h1 { margin: 0; font-size: 24px; font-weight: 700; color: #0f172a; letter-spacing: -0.02em; }
    .ev-head p { margin: 4px 0 0; font-size: 13px; color: #64748b; }

    .ev-banner {
        display: flex; align-items: flex-start; gap: 10px;
        padding: 12px 16px; border-radius: 10px;
        border: 1px solid #86efac; background: #dcfce7;
    }
    .ev-banner-title { font-size: 13px; font-weight: 600; color: #14532d; }
    .ev-banner-desc { font-size: 12px; color: #15803d; margin-top: 2px; }

    .ev-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 310px;
        gap: 16px;
        align-items: start;
    }
    @media (max-width: 960px) {
        .ev-grid { grid-template-columns: 1fr; }
    }

    .ev-col { display: flex; flex-direction: column; gap: 14px; min-width: 0; }

    .ev-card {
        background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .ev-umkm {
        padding: 14px 16px; display: flex; align-items: center;
        justify-content: space-between; gap: 12px; flex-wrap: wrap;
    }
    .ev-umkm-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .ev-av {
        width: 40px; height: 40px; border-radius: 10px;
        background: #eff6ff; color: #2563eb; font-size: 12px; font-weight: 600;
        display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .ev-umkm-top { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .ev-umkm-top h2 { margin: 0; font-size: 14px; font-weight: 600; color: #0f172a; }
    .ev-umkm-sub { font-size: 11.5px; color: #64748b; margin-top: 3px; }

    .ev-badge {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 3px 9px; border-radius: 999px;
        background: #dcfce7; color: #15803d; font-size: 11px; font-weight: 500;
    }

    .ev-form-card { padding: 20px; }
    .ev-form-head { display: flex; align-items: center; gap: 8px; margin-bottom: 16px; }
    .ev-form-head h2 { margin: 0; font-size: 14px; font-weight: 600; color: #0f172a; }

    .ev-field { margin-bottom: 16px; }
    .ev-lbl { display: block; font-size: 12px; font-weight: 600; color: #1e293b; margin-bottom: 6px; }
    .ev-req { color: #e11d48; }
    .ev-hint { font-size: 11px; color: #94a3b8; margin-top: 5px; }

    .ev-stars { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    .ev-star-opt { display: inline-flex; align-items: center; cursor: pointer; user-select: none; position: relative; }
    .ev-star-opt.is-ro { pointer-events: none; opacity: 0.8; }
    .ev-star-opt input { position: absolute; opacity: 0; pointer-events: none; }
    .ev-star-svg { width: 30px; height: 30px; display: block; transition: color 0.15s ease; }
    .ev-star-on { color: #f59e0b; }
    .ev-star-opt:hover .ev-star-svg { color: #d97706; }
    .ev-star-off { color: #cbd5e1; }
    .ev-rating-txt { font-size: 13px; font-weight: 700; color: #0f172a; margin-left: 8px; }

    .ev-textarea {
        width: 100%; border: 1px solid #cbd5e1; border-radius: 10px;
        padding: 10px 14px; font-size: 12.5px; color: #0f172a;
        font-family: inherit; resize: vertical; box-sizing: border-box;
    }
    .ev-textarea:focus { outline: none; border-color: #2563eb; }
    .ev-textarea:disabled { background: #f1f5f9; }

    .ev-warn {
        display: flex; align-items: flex-start; gap: 8px;
        padding: 10px 14px; border-radius: 10px;
        border: 1px solid #fde68a; background: #fffbeb;
        font-size: 11.5px; color: #78350f; margin-bottom: 16px;
    }

    .ev-actions { display: flex; justify-content: flex-end; }
    .ev-btn {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 9px 16px; border-radius: 10px; border: 0;
        background: #2563eb; color: #fff; font-size: 12.5px; font-weight: 500;
        cursor: pointer;
    }
    .ev-btn:hover { background: #1d4ed8; }
    .ev-done {
        display: inline-flex; align-items: center; padding: 9px 16px;
        border-radius: 10px; background: #f1f5f9; color: #475569;
        font-size: 12.5px; font-weight: 500;
    }

    .ev-side { padding: 20px; display: flex; flex-direction: column; gap: 14px; }
    .ev-side-head { display: flex; align-items: center; gap: 10px; }
    .ev-side-head h3 { margin: 0; font-size: 16px; font-weight: 700; color: #0f172a; letter-spacing: -0.01em; }
    .ev-side p { margin: 0; font-size: 13.5px; color: #475569; line-height: 1.55; }
    .ev-avg-box {
        background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;
    }
    .ev-avg-lbl { font-size: 12.5px; color: #64748b; }
    .ev-avg-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 8px; }
    .ev-avg-stars { display: inline-flex; align-items: center; gap: 3px; }
    .ev-avg-star { width: 17px; height: 17px; display: block; }
    .ev-avg-num { font-size: 15px; font-weight: 700; color: #0f172a; margin-left: 2px; }
    .ev-avg-cnt { font-size: 13px; color: #64748b; }
    .ev-err { margin: 0; padding-left: 18px; }
</style>
@endpush

@section('content')
    <div class="ev-wrap">
        <div class="ev-head">
            <h1>Evaluasi UMKM</h1>
            <p>Berikan penilaian terhadap UMKM setelah kesepakatan selesai.</p>
        </div>

        @if ($errors->any())
            <div class="al bad">
                <i data-lucide="circle-alert" class="ic" width="19" height="19"></i>
                <ul class="ev-err">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (! $agreementModel)
            <div class="al warn">
                <i data-lucide="triangle-alert" class="ic" width="19" height="19"></i>
                <div>
                    Data kesepakatan tidak tersedia. Silakan kembali ke
                    <a href="{{ route('kandidat.evaluasi.index') }}">Riwayat &amp; Evaluasi</a>.
                </div>
            </div>
        @else
            <div class="ev-banner">
                <i data-lucide="circle-check" class="ic" width="18" height="18" style="color:#15803d;flex-shrink:0;margin-top:1px"></i>
                <div>
                    <div class="ev-banner-title">Kesepakatan selesai</div>
                    <div class="ev-banner-desc">
                        Hasil pekerjaan disetujui (30 Nov 2026) dan seluruh termin dikonfirmasi diterima (1 Des 2026). Evaluasi sekarang dapat diberikan.
                    </div>
                </div>
            </div>

            <div class="ev-grid">
                <div class="ev-col">
                    <div class="ev-card ev-umkm">
                        <div class="ev-umkm-left">
                            <div class="ev-av">{{ $umkmInitials }}</div>
                            <div style="min-width:0">
                                <div class="ev-umkm-top">
                                    <h2>{{ $umkmName }}</h2>
                                    <span class="ev-badge">
                                        <i data-lucide="badge-check" class="ic" width="13" height="13"></i>
                                        <span>UMKM Terverifikasi</span>
                                    </span>
                                </div>
                                <div class="ev-umkm-sub">
                                    {{ $projectTitle }} · {{ $agreementCode }} · 10 Nov – 1 Des 2026
                                </div>
                            </div>
                        </div>

                        <span class="ev-badge">
                            <i data-lucide="flag" class="ic" width="14" height="14"></i>
                            <span>Selesai</span>
                        </span>
                    </div>

                    <div class="ev-card ev-form-card" @if ($isReadOnly) dusk="evaluation-readonly" @endif>
                        <div class="ev-form-head">
                            <i data-lucide="star" class="ic" width="17" height="17" style="color:#2563eb"></i>
                            <h2>Evaluasi UMKM</h2>
                        </div>

                        <form method="POST" action="{{ route('kandidat.kesepakatan.evaluasi.store', $agreementModel->id) }}">
                            @csrf

                            <div class="ev-field">
                                <label class="ev-lbl">Rating <span class="ev-req">*</span></label>
                                <div id="rating-stars" class="ev-stars">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <label data-star-value="{{ $i }}" class="ev-star-opt {{ $isReadOnly ? 'is-ro' : '' }}">
                                            <input
                                                type="radio"
                                                name="rating"
                                                value="{{ $i }}"
                                                {{ $selectedRating === $i ? 'checked' : '' }}
                                                {{ $isReadOnly ? 'disabled' : '' }}
                                            >
                                            <svg class="ev-star-svg {{ ($selectedRating > 0 && $i <= $selectedRating) ? 'ev-star-on' : 'ev-star-off' }}" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                                            </svg>
                                        </label>
                                    @endfor
                                    <span id="rating-label" class="ev-rating-txt">
                                        @if ($selectedRating > 0)
                                            {{ $selectedRating }} - {{ $ratingLabels[$selectedRating] ?? '' }}
                                        @else
                                            Belum dipilih
                                        @endif
                                    </span>
                                </div>
                                <div class="ev-hint">Skala 1–5.</div>
                            </div>

                            <div class="ev-field">
                                <label for="comment" class="ev-lbl">Komentar</label>
                                <textarea
                                    id="comment"
                                    name="comment"
                                    rows="3"
                                    class="ev-textarea"
                                    placeholder="Brief jelas sejak awal, umpan balik revisi spesifik, dan pembayaran setiap termin tepat waktu."
                                    {{ $isReadOnly ? 'disabled' : '' }}
                                >{{ $commentValue }}</textarea>
                                <div class="ev-hint">Opsional, ditampilkan bersama rating.</div>
                            </div>

                            <div class="ev-warn">
                                <i data-lucide="triangle-alert" class="ic" width="16" height="16" style="color:#d97706;flex-shrink:0;margin-top:1px"></i>
                                <span>
                                    Evaluasi hanya dapat diberikan satu kali untuk setiap kesepakatan dan tidak dapat diubah atau dihapus setelah dikirim.
                                </span>
                            </div>

                            <div class="ev-actions">
                                @if (! $isReadOnly)
                                    <button type="submit" class="ev-btn">
                                        <i data-lucide="send" class="ic" width="16" height="16"></i>
                                        <span>Kirim Evaluasi</span>
                                    </button>
                                @else
                                    <span class="ev-done">Evaluasi Sudah Terkirim</span>
                                @endif
                            </div>
                        </form>
                    </div>
                </div>

                <aside class="ev-card ev-side">
                    <div class="ev-side-head">
                        <i data-lucide="info" class="ic" width="18" height="18" style="color:#2563eb;flex-shrink:0"></i>
                        <h3>Untuk Apa Evaluasi Ini?</h3>
                    </div>

                    <p>
                        Rating Anda membentuk rata-rata penilaian yang ditampilkan pada profil {{ $umkmName }} dan dapat dilihat kandidat lain sebelum melamar.
                    </p>

                    <div class="ev-avg-box">
                        <div class="ev-avg-lbl">Rata-rata saat ini</div>
                        <div class="ev-avg-row">
                            <span class="ev-avg-stars">
                                @for ($s = 1; $s <= 5; $s++)
                                    <svg class="ev-avg-star {{ $s <= $filledStars ? 'ev-star-on' : 'ev-star-off' }}" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                                    </svg>
                                @endfor
                            </span>
                            <span class="ev-avg-num">{{ number_format($avgRating, 1, ',', '.') }}</span>
                            <span class="ev-avg-cnt">dari {{ $totalEval }} evaluasi</span>
                        </div>
                    </div>
                </aside>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }

        const labels = @json($ratingLabels);
        const labelEl = document.getElementById('rating-label');
        const options = document.querySelectorAll('.ev-star-opt');

        function renderStars(activeValue) {
            options.forEach((opt) => {
                const val = Number(opt.dataset.starValue);
                const icon = opt.querySelector('.ev-star-svg');
                if (icon) {
                    const isOn = activeValue > 0 && val <= activeValue;
                    icon.classList.toggle('ev-star-on', isOn);
                    icon.classList.toggle('ev-star-off', !isOn);
                }
            });
            if (labelEl) {
                labelEl.textContent = (activeValue > 0 && labels[activeValue])
                    ? `${activeValue} - ${labels[activeValue]}`
                    : 'Belum dipilih';
            }
        }

        document.querySelectorAll('input[name="rating"]').forEach((radio) => {
            radio.addEventListener('change', (e) => renderStars(Number(e.target.value)));
        });
    })();
</script>
@endpush