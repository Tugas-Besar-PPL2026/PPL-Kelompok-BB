@extends('layouts.app')

@section('title', 'Evaluasi Kandidat')

@push('styles')
<style>
    .eval-wrap {
        max-width: 1120px;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }
    .eval-header {
        margin-bottom: 12px;
    }
    .eval-header h1 {
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin: 0;
        line-height: 1.25;
    }
    .eval-header p {
        font-size: 13px;
        color: #64748b;
        margin: 4px 0 0;
        line-height: 1.45;
    }
    .eval-banner {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px 16px;
        border-radius: 10px;
        background: #f3fdf6;
        border: 1px solid #ccefd9;
        color: #166534;
        font-size: 12.5px;
        line-height: 1.45;
    }
    .eval-banner-warn {
        background: #fffbeb;
        border-color: #fde68a;
        color: #92400e;
    }
    .eval-banner-title {
        font-weight: 600;
        color: #14532d;
        margin-bottom: 2px;
    }
    .eval-banner-link {
        font-weight: 600;
        color: #15803d;
        text-decoration: underline;
        margin-left: 4px;
    }
    .eval-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 304px;
        gap: 18px;
        align-items: start;
        margin-top: 14px;
    }
    @media (max-width: 980px) {
        .eval-grid {
            grid-template-columns: 1fr;
        }
    }
    .eval-col {
        display: flex;
        flex-direction: column;
        gap: 14px;
        min-width: 0;
    }
    .eval-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 18px 20px;
    }
    .eval-candidate-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 18px;
    }
    .eval-candidate-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }
    .eval-avatar {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: #eff6ff;
        color: #2563eb;
        font-weight: 700;
        font-size: 11.5px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .eval-candidate-name {
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        margin: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .eval-candidate-meta {
        font-size: 11px;
        color: #64748b;
        margin: 2px 0 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .eval-badge-done {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 500;
        background: #f4fdf7;
        color: #16a34a;
        border: 1px solid #bbf7d0;
        flex-shrink: 0;
        line-height: 1;
    }
    .eval-badge-pending {
        display: inline-flex;
        align-items: center;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 10.5px;
        font-weight: 500;
        background: #f1f5f9;
        color: #475569;
        flex-shrink: 0;
        line-height: 1.2;
    }
    .eval-section-title {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        margin: 0 0 14px;
    }
    .eval-label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 6px;
    }
    .eval-stars-row {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }
    .eval-stars-group {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .eval-star-btn {
        background: none;
        border: 0;
        padding: 0;
        width: 28px;
        height: 28px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #f59e0b;
        cursor: pointer;
        transition: transform 0.1s ease;
    }
    .eval-star-btn:hover {
        transform: scale(1.06);
    }
    .eval-star-btn.is-off {
        color: #cbd5e1;
    }
    .eval-rating-text {
        font-size: 12.5px;
        font-weight: 600;
        color: #1e293b;
    }
    .eval-hint {
        font-size: 11px;
        color: #94a3b8;
        margin-top: 4px;
    }
    .eval-textarea {
        width: 100%;
        min-height: 92px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 10px 12px;
        font-size: 12.5px;
        line-height: 1.5;
        color: #334155;
        resize: vertical;
        box-sizing: border-box;
        font-family: inherit;
        background: #ffffff;
    }
    .eval-textarea:focus {
        outline: none;
        border-color: #2563eb;
    }
    .eval-warn {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 12px;
        border-radius: 9px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
        font-size: 11.5px;
        line-height: 1.4;
        margin-top: 14px;
    }
    .eval-actions {
        display: flex;
        justify-content: flex-end;
        margin-top: 14px;
    }
    .eval-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8.5px 15px;
        border-radius: 8px;
        border: 0;
        background: #2563eb;
        color: #ffffff;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
    }
    .eval-btn-primary:hover {
        background: #1d4ed8;
    }
    .eval-others-card {
        padding: 16px;
    }
    .eval-others-title {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12.5px;
        font-weight: 600;
        color: #0f172a;
        margin: 0 0 10px;
        line-height: 1.2;
    }
    .eval-others-list {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .eval-other-item {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        width: 100%;
        text-align: left;
        padding: 8px;
        border-radius: 8px;
        border: 1px solid transparent;
        background: transparent;
        text-decoration: none;
    }
    .eval-other-item:hover {
        background: #f8fafc;
    }
    .eval-other-item.is-active {
        background: #f6f9ff;
        border-color: #dbeafe;
    }
    .eval-other-item.is-preview {
        cursor: default;
    }
    .eval-other-avatar {
        width: 26px;
        height: 26px;
        border-radius: 7px;
        background: #eff6ff;
        color: #2563eb;
        font-size: 10px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
    }
    .eval-other-body {
        min-width: 0;
        flex: 1;
    }
    .eval-other-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }
    .eval-other-name {
        font-size: 11.5px;
        font-weight: 600;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .eval-other-rating {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 11px;
        font-weight: 600;
        color: #334155;
        flex-shrink: 0;
    }
    .eval-other-rating .star-icon {
        color: #f59e0b;
    }
    .eval-other-project {
        font-size: 10px;
        color: #64748b;
        margin-top: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .eval-alert-ok {
        margin-bottom: 12px;
        padding: 10px 14px;
        border-radius: 9px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
        font-size: 12px;
        font-weight: 500;
    }
    .eval-alert-err {
        margin-bottom: 12px;
        padding: 10px 14px;
        border-radius: 9px;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
        font-size: 12px;
    }
    .eval-readonly-box {
        padding: 14px 16px;
        border-radius: 10px;
        background: #f8fbff;
        border: 1px solid #dbeafe;
        font-size: 12.5px;
        color: #1e293b;
    }
    .sr-only {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }
</style>
@endpush

@section('content')
@php
    $ratingLabels = [
        1 => 'Sangat kurang',
        2 => 'Kurang',
        3 => 'Cukup',
        4 => 'Baik',
        5 => 'Sangat baik',
    ];

    $candidateDisplayName = $candidateName ?? ($candidate->name ?? 'Maddie Elordi');
    $candidateInitials = collect(explode(' ', trim($candidateDisplayName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $candidateInitials = $candidateInitials !== '' ? $candidateInitials : 'ME';

    $agreementCode = isset($agreement)
        ? 'KSP-' . date('Y') . '-' . str_pad((string) $agreement->id, 3, '0', STR_PAD_LEFT)
        : 'KSP-2026-001';

    $periodText = '';
    if (isset($agreement)) {
        if (! empty($agreement->start_date) && ! empty($agreement->deadline)) {
            $periodText = ' · ' . \Illuminate\Support\Carbon::parse($agreement->start_date)->locale('id')->translatedFormat('d M')
                . ' – ' . \Illuminate\Support\Carbon::parse($agreement->deadline)->locale('id')->translatedFormat('d M Y');
        } elseif (! empty($agreement->deadline)) {
            $periodText = ' · Tenggat ' . \Illuminate\Support\Carbon::parse($agreement->deadline)->locale('id')->translatedFormat('d M Y');
        }
    }

    $completedFlag = (bool) ($isCompleted ?? true);
    $currentEvaluation = $existingEvaluation ?? null;
    // Samakan default preview bintang dengan mockup (5 · Sangat baik) jika belum ada input/evaluasi
    $selectedRating = (int) old('rating', $currentEvaluation->rating ?? 5);
    $others = collect($otherEvaluations ?? []);

    $fallbackOthers = [
        [
            'initials' => 'ME',
            'name' => 'Maddie Elordi',
            'project_title' => 'Redesain Katalog Digital & Label Kemasan',
            'rating' => 5,
            'is_completed' => true,
            'is_current' => true,
        ],
        [
            'initials' => 'NP',
            'name' => 'Nadia Putri Rahma',
            'project_title' => 'Redesain Katalog Digital & Label Kemasan',
            'rating' => null,
            'is_completed' => false,
            'is_current' => false,
        ],
        [
            'initials' => 'RW',
            'name' => 'Rizky Wibowo',
            'project_title' => 'Survei Kepuasan Pelanggan',
            'rating' => 5,
            'is_completed' => true,
            'is_current' => false,
        ],
        [
            'initials' => 'AL',
            'name' => 'Ayu Lestari',
            'project_title' => 'Survei Kepuasan Pelanggan',
            'rating' => 4,
            'is_completed' => true,
            'is_current' => false,
        ],
    ];
@endphp

<div class="eval-wrap">
    <div class="eval-header">
        <h1>Evaluasi Kandidat</h1>
        <p>Berikan penilaian terhadap kinerja kandidat setelah kesepakatan selesai.</p>
    </div>

    @if (session('success'))
        <div dusk="alert-success" class="eval-alert-ok">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div dusk="alert-error" class="eval-alert-err">
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($completedFlag)
        <div class="eval-banner">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:1.5px;">
                <circle cx="12" cy="12" r="9.25" />
                <path d="m8.75 12.15 2.2 2.25 4.55-4.85" />
            </svg>
            <div>
                <div class="eval-banner-title">Kesepakatan selesai</div>
                <div>
                    Hasil pekerjaan disetujui dan seluruh termin dikonfirmasi diterima. Evaluasi sekarang dapat diberikan.
                    @if (isset($agreement) && \Illuminate\Support\Facades\Route::has('umkm.kesepakatan.show'))
                        <a href="{{ route('umkm.kesepakatan.show', $agreement) }}" class="eval-banner-link">Lihat Kesepakatan</a>
                    @endif
                </div>
            </div>
        </div>
    @else
        <div dusk="evaluation-locked-status" class="eval-banner eval-banner-warn">
            <span>Evaluasi hanya dapat dilakukan setelah kesepakatan berstatus <strong>Selesai</strong>.</span>
        </div>
    @endif

    <div class="eval-grid">
        <div class="eval-col">
            <div class="eval-card eval-candidate-head">
                <div class="eval-candidate-left">
                    <div class="eval-avatar">{{ $candidateInitials }}</div>
                    <div style="min-width:0;">
                        <h2 class="eval-candidate-name">{{ $candidateDisplayName }}</h2>
                        <p class="eval-candidate-meta">
                            {{ $project->title ?? $project->name ?? 'Redesain Katalog Digital & Label Kemasan' }} &middot; {{ $agreementCode }}{{ $periodText }}
                        </p>
                    </div>
                </div>

                @if ($completedFlag)
                    <span class="eval-badge-done">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 21V4" />
                            <path d="M4 5h14l-2.6 4.5L18 14H4" />
                        </svg>
                        <span>Selesai</span>
                    </span>
                @else
                    <span class="eval-badge-pending">Belum selesai</span>
                @endif
            </div>

            <div class="eval-card">
                <h2 class="eval-section-title">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3.5l2.75 5.57 6.15.9-4.45 4.33 1.05 6.12L12 17.65l-5.5 2.87 1.05-6.12-4.45-4.33 6.15-.9L12 3.5z" />
                    </svg>
                    <span>Evaluasi Kinerja Kandidat</span>
                </h2>

                @if ($currentEvaluation)
                    <div dusk="evaluation-readonly" class="eval-readonly-box">
                        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#1d4ed8;margin-bottom:6px;">
                            Evaluasi Terkirim (Read-Only)
                        </div>
                        <div style="margin-bottom:6px;">
                            <strong>Rating:</strong>
                            <span dusk="readonly-rating" style="color:#d97706;font-weight:600;">{{ $currentEvaluation->rating }} / 5</span>
                            <span style="color:#64748b;">&middot; {{ $ratingLabels[$currentEvaluation->rating] ?? '' }}</span>
                        </div>
                        <div>
                            <strong>Komentar:</strong>
                            <span dusk="readonly-comment">{{ $currentEvaluation->comment ?: '-' }}</span>
                        </div>
                    </div>
                @elseif (! $completedFlag)
                    <div class="eval-readonly-box" style="background:#f8fafc;border-color:#e2e8f0;color:#475569;">
                        Form evaluasi terkunci karena status kesepakatan belum <strong>Selesai</strong>.
                    </div>
                @else
                    <form method="POST" action="{{ isset($agreement) ? route('umkm.kesepakatan.evaluasi.store', $agreement) : '#' }}">
                        @csrf

                        <div style="margin-bottom:14px;">
                            <label for="rating" class="eval-label">Rating <span style="color:#ef4444;">*</span></label>
                            <div class="eval-stars-row">
                                <div class="eval-stars-group" id="eval-stars">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <button type="button"
                                                data-star="{{ $i }}"
                                                dusk="star-{{ $i }}"
                                                class="eval-star-btn {{ $selectedRating >= $i ? '' : 'is-off' }}"
                                                aria-label="Pilih {{ $i }} bintang">
                                            <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M12 2.6c.45 0 .87.25 1.08.66l2.38 4.82 5.32.77c.45.07.82.38.96.81.14.43.02.9-.3 1.21l-3.85 3.75.91 5.3c.08.45-.11.9-.48 1.16-.37.27-.86.3-1.26.09L12 18.3l-4.76 2.5c-.4.21-.89.18-1.26-.09-.37-.26-.56-.71-.48-1.16l.91-5.3-3.85-3.75c-.32-.31-.44-.78-.3-1.21.14-.43.51-.74.96-.81l5.32-.77 2.38-4.82c.21-.41.63-.66 1.08-.66z" />
                                            </svg>
                                        </button>
                                    @endfor
                                </div>
                                <span id="eval-rating-label" class="eval-rating-text">
                                    {{ $selectedRating > 0 ? $selectedRating . ' · ' . ($ratingLabels[$selectedRating] ?? '') : 'Pilih rating 1–5' }}
                                </span>
                            </div>

                            <select id="rating" name="rating" dusk="input-rating" class="sr-only">
                                <option value="">-- Pilih Rating --</option>
                                @for ($i = 1; $i <= 5; $i++)
                                    <option value="{{ $i }}" @selected($selectedRating === $i)>{{ $i }} &middot; {{ $ratingLabels[$i] }}</option>
                                @endfor
                            </select>
                            <div class="eval-hint">Skala 1&ndash;5.</div>
                        </div>

                        <div>
                            <label for="comment" class="eval-label">Komentar</label>
                            <textarea id="comment"
                                      name="comment"
                                      dusk="input-comment"
                                      rows="4"
                                      maxlength="1000"
                                      placeholder="Desain rapi dan file siap cetak tanpa kendala di percetakan. Komunikatif, revisi dikerjakan cepat dan tepat sasaran."
                                      class="eval-textarea">{{ old('comment') }}</textarea>
                            <div class="eval-hint">Opsional, ditampilkan bersama rating.</div>
                        </div>

                        <div class="eval-warn">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                                <path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                            </svg>
                            <span>Evaluasi hanya dapat diberikan satu kali untuk setiap kesepakatan dan tidak dapat diubah atau dihapus setelah dikirim.</span>
                        </div>

                        <div class="eval-actions">
                            <button type="submit" dusk="btn-submit-evaluation" class="eval-btn-primary">
                                <svg width="13.5" height="13.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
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

        <aside class="eval-card eval-others-card">
            <h2 class="eval-others-title">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="8" y1="6" x2="21" y2="6" />
                    <line x1="8" y1="12" x2="21" y2="12" />
                    <line x1="8" y1="18" x2="21" y2="18" />
                    <line x1="3" y1="6" x2="3.01" y2="6" />
                    <line x1="3" y1="12" x2="3.01" y2="12" />
                    <line x1="3" y1="18" x2="3.01" y2="18" />
                </svg>
                <span>Evaluasi Lainnya</span>
            </h2>

            <div class="eval-others-list">
                @if ($others->isNotEmpty())
                    @foreach ($others as $row)
                        @php
                            $rowAgreement = $row instanceof \App\Models\Agreement ? $row : data_get($row, 'agreement');
                            $rowAgreementId = $rowAgreement?->id ?? data_get($row, 'agreement_id');
                            $isCurrent = isset($agreement) && $rowAgreementId === $agreement->id;
                            $rowName = data_get($row, 'candidate_name', '-');
                            $rowInitials = collect(explode(' ', trim($rowName)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
                                ->implode('');
                            $rowInitials = $rowInitials !== '' ? $rowInitials : '-';
                            $rowTitle = data_get($row, 'project_title', 'Proyek UMKM');
                            $rowRating = data_get($row, 'rating');
                            $rowCompleted = (bool) data_get($row, 'is_completed', false);
                        @endphp
                        <a href="{{ $rowAgreement ? route('umkm.kesepakatan.evaluasi.create', $rowAgreement) : '#' }}"
                           class="eval-other-item {{ $isCurrent ? 'is-active' : '' }}">
                            <div class="eval-other-avatar">{{ $rowInitials }}</div>
                            <div class="eval-other-body">
                                <div class="eval-other-top">
                                    <span class="eval-other-name">{{ $rowName }}</span>
                                    @if ($rowRating !== null)
                                        <span class="eval-other-rating"><span class="star-icon">&#9733;</span> {{ $rowRating }}</span>
                                    @elseif (! $rowCompleted)
                                        <span class="eval-badge-pending">Belum selesai</span>
                                    @endif
                                </div>
                                <div class="eval-other-project">{{ $rowTitle }}</div>
                            </div>
                        </a>
                    @endforeach
                @else
                    @foreach ($fallbackOthers as $row)
                        <div class="eval-other-item is-preview {{ !empty($row['is_current']) ? 'is-active' : '' }}">
                            <div class="eval-other-avatar">{{ $row['initials'] }}</div>
                            <div class="eval-other-body">
                                <div class="eval-other-top">
                                    <span class="eval-other-name">{{ $row['name'] }}</span>
                                    @if ($row['rating'] !== null)
                                        <span class="eval-other-rating"><span class="star-icon">&#9733;</span> {{ $row['rating'] }}</span>
                                    @elseif (! $row['is_completed'])
                                        <span class="eval-badge-pending">Belum selesai</span>
                                    @endif
                                </div>
                                <div class="eval-other-project">{{ $row['project_title'] }}</div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const select = document.getElementById('rating');
    const label = document.getElementById('eval-rating-label');
    const buttons = Array.from(document.querySelectorAll('#eval-stars .eval-star-btn'));
    const labels = {
        1: '1 · Sangat kurang',
        2: '2 · Kurang',
        3: '3 · Cukup',
        4: '4 · Baik',
        5: '5 · Sangat baik',
    };

    function paintStars(val) {
        const num = Number(val) || 0;
        buttons.forEach((btn) => {
            const starVal = Number(btn.dataset.star);
            btn.classList.toggle('is-off', num === 0 || starVal > num);
        });
        if (label) {
            label.textContent = num > 0 ? (labels[num] || String(num)) : 'Pilih rating 1–5';
        }
    }

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (select) {
                select.value = btn.dataset.star;
                select.dispatchEvent(new Event('change'));
            }
            paintStars(btn.dataset.star);
        });
    });

    if (select) {
        paintStars(select.value);
    }
})();
</script>
@endpush