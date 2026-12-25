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
        line-height: 1.3;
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
        padding: 3.5px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 500;
        background: #f4fdf7;
        color: #16a34a;
        border: 1px solid #bbf7d0;
        flex-shrink: 0;
        line-height: 1;
    }
    .eval-badge-done svg {
        display: block;
        flex-shrink: 0;
    }
    .eval-badge-pending {
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        border-radius: 6px;
        font-size: 10px;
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
    }
    #preview-stars {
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
        min-height: 76px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 10px 12px;
        font-size: 12px;
        line-height: 1.5;
        color: #334155;
        resize: none;
        box-sizing: border-box;
        font-family: inherit;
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
        padding: 8.5px 14px;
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
        gap: 3px;
    }
    .eval-other-item {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        width: 100%;
        text-align: left;
        padding: 7px 8px;
        border-radius: 8px;
        border: 1px solid transparent;
        background: transparent;
        cursor: pointer;
    }
    .eval-other-item:hover {
        background: #f8fafc;
    }
    .eval-other-item.is-active {
        background: #f6f9ff;
        border-color: #e6effe;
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
    .eval-other-project {
        font-size: 10px;
        color: #64748b;
        margin-top: 1.5px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .eval-alert-info {
        margin-bottom: 12px;
        padding: 10px 14px;
        border-radius: 9px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e3a8a;
        font-size: 12px;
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
    .eval-item-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
    }
    .eval-item-meta {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-shrink: 0;
    }
    .eval-score-pill {
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }
    .eval-hidden {
        display: none;
    }
</style>
@endpush

@section('content')
@php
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

<div class="eval-wrap">
    <div class="eval-header">
        <h1>Evaluasi Kandidat</h1>
        <p>Berikan penilaian terhadap kinerja kandidat setelah kesepakatan selesai.</p>
    </div>

    @if ($items->isEmpty())
        @php $active = $previewCandidates['maddie']; @endphp

        <div id="preview-toast" class="eval-alert-info eval-hidden">
            Ini mode pratinjau (belum ada kesepakatan di database). Buka
            <a href="{{ route('umkm.kesepakatan.index') }}" class="eval-banner-link">Kesepakatan &amp; Progres</a>
            untuk mengirim evaluasi asli.
        </div>

        <div id="preview-error" class="eval-alert-err eval-hidden">
            Rating wajib dipilih (skala 1&ndash;5) sebelum mengirim evaluasi.
        </div>

        <div class="eval-banner">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:1.5px;">
                <circle cx="12" cy="12" r="9.25" />
                <path d="m8.75 12.15 2.2 2.25 4.55-4.85" />
            </svg>
            <div>
                <div class="eval-banner-title">Kesepakatan selesai</div>
                <div>
                    Hasil pekerjaan disetujui (10 Nov 2026) dan seluruh termin dikonfirmasi diterima (1 Des 2026). Evaluasi sekarang dapat diberikan.
                    <a href="{{ route('umkm.kesepakatan.index') }}" class="eval-banner-link">Lihat Kesepakatan</a>
                </div>
            </div>
        </div>

        <div class="eval-grid">
            <div class="eval-col">
                <div class="eval-card eval-candidate-head">
                    <div class="eval-candidate-left">
                        <div id="active-initials" class="eval-avatar">{{ $active['initials'] }}</div>
                        <div style="min-width:0;">
                            <h2 id="active-name" class="eval-candidate-name">{{ $active['name'] }}</h2>
                            <p id="active-meta" class="eval-candidate-meta">
                                {{ $active['project'] }} &middot; {{ $active['code'] }} &middot; {{ $active['period'] }}
                            </p>
                        </div>
                    </div>

                    <span id="active-status" class="eval-badge-done">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 21V4" />
                            <path d="M4 5h14l-2.6 4.5L18 14H4" />
                        </svg>
                        <span>{{ $active['status'] }}</span>
                    </span>
                </div>

                <div class="eval-card">
                    <h2 class="eval-section-title">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                            <path d="M12 3.5l2.75 5.57 6.15.9-4.45 4.33 1.05 6.12L12 17.65l-5.5 2.87 1.05-6.12-4.45-4.33 6.15-.9L12 3.5z" />
                        </svg>
                        <span>Evaluasi Kinerja Kandidat</span>
                    </h2>

                    <div style="margin-bottom:13px;">
                        <label class="eval-label">Rating <span style="color:#ef4444;">*</span></label>
                        <div class="eval-stars-row">
                            <div id="preview-stars">
                                @for ($i = 1; $i <= 5; $i++)
                                    <button type="button" data-star="{{ $i }}" dusk="star-{{ $i }}"
                                            class="eval-star-btn preview-star" aria-label="{{ $i }} bintang">
                                        <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M12 2.6c.45 0 .87.25 1.08.66l2.38 4.82 5.32.77c.45.07.82.38.96.81.14.43.02.9-.3 1.21l-3.85 3.75.91 5.3c.08.45-.11.9-.48 1.16-.37.27-.86.3-1.26.09L12 18.3l-4.76 2.5c-.4.21-.89.18-1.26-.09-.37-.26-.56-.71-.48-1.16l.91-5.3-3.85-3.75c-.32-.31-.44-.78-.3-1.21.14-.43.51-.74.96-.81l5.32-.77 2.38-4.82c.21-.41.63-.66 1.08-.66z" />
                                        </svg>
                                    </button>
                                @endfor
                            </div>
                            <span id="preview-rating-label" class="eval-rating-text">
                                {{ $active['rating'] }} &middot; {{ $active['rating_label'] }}
                            </span>
                        </div>
                        <div class="eval-hint">Skala 1&ndash;5.</div>
                    </div>

                    <div>
                        <label for="preview-comment" class="eval-label">Komentar</label>
                        <textarea id="preview-comment" dusk="comment-input" rows="3" spellcheck="false"
                                  class="eval-textarea">{{ $active['comment'] }}</textarea>
                        <div class="eval-hint">Opsional, ditampilkan bersama rating.</div>
                    </div>

                    <div class="eval-warn">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                            <path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                        </svg>
                        <span>Evaluasi hanya dapat diberikan satu kali untuk setiap kesepakatan dan tidak dapat diubah atau dihapus setelah dikirim.</span>
                    </div>

                    <div class="eval-actions">
                        <button type="button" id="preview-submit-btn" dusk="btn-submit-evaluation" class="eval-btn-primary">
                            <svg width="13.5" height="13.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 2 11 13" />
                                <path d="m22 2-7 20-4-9-9-4 20-7z" />
                            </svg>
                            <span>Kirim Evaluasi</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="eval-card eval-others-card">
                <h2 class="eval-others-title">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="4.5" cy="7" r="1.15" fill="#2563eb" stroke="none" />
                        <circle cx="4.5" cy="12" r="1.15" fill="#2563eb" stroke="none" />
                        <circle cx="4.5" cy="17" r="1.15" fill="#2563eb" stroke="none" />
                        <path d="M8.5 7H19.5M8.5 12H19.5M8.5 17H19.5" />
                    </svg>
                    <span>Evaluasi Lainnya</span>
                </h2>

                <div id="preview-others-list" class="eval-others-list">
                    @foreach ($previewOthers as $key)
                        @php $row = $previewCandidates[$key]; @endphp
                        <button type="button" data-preview-key="{{ $key }}"
                                class="eval-other-item preview-other-item {{ $key === 'maddie' ? 'is-active' : '' }}">
                            <div class="eval-other-avatar">{{ $row['initials'] }}</div>
                            <div class="eval-other-body">
                                <div class="eval-other-top">
                                    <span class="eval-other-name">{{ $row['name'] }}</span>
                                    @if ($row['completed'])
                                        <span class="eval-other-rating">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="#f59e0b">
                                                <path d="M12 2.6c.45 0 .87.25 1.08.66l2.38 4.82 5.32.77c.45.07.82.38.96.81.14.43.02.9-.3 1.21l-3.85 3.75.91 5.3c.08.45-.11.9-.48 1.16-.37.27-.86.3-1.26.09L12 18.3l-4.76 2.5c-.4.21-.89.18-1.26-.09-.37-.26-.56-.71-.48-1.16l.91-5.3-3.85-3.75c-.32-.31-.44-.78-.3-1.21.14-.43.51-.74.96-.81l5.32-.77 2.38-4.82c.21-.41.63-.66 1.08-.66z" />
                                            </svg>
                                            <span>{{ $row['rating'] }}</span>
                                        </span>
                                    @else
                                        <span class="eval-badge-pending">Belum selesai</span>
                                    @endif
                                </div>
                                <div class="eval-other-project">{{ $row['project'] }}</div>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    @else
        <div class="eval-col" style="margin-top:14px;">
            @foreach ($items as $item)
                <div class="eval-card eval-item-row">
                    <div style="min-width:0;">
                        <div class="eval-candidate-name">{{ $item['candidate_name'] }}</div>
                        <div class="eval-candidate-meta">
                            {{ $item['project_title'] }} &middot; KSP-{{ str_pad((string) $item['agreement']->id, 3, '0', STR_PAD_LEFT) }}
                        </div>
                    </div>

                    <div class="eval-item-meta">
                        @if ($item['evaluation'])
                            <span class="eval-score-pill">&#9733; {{ $item['evaluation']->rating }} / 5</span>
                        @elseif ($item['is_completed'])
                            <span class="eval-badge-done">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 21V4" />
                                    <path d="M4 5h14l-2.6 4.5L18 14H4" />
                                </svg>
                                <span>Selesai</span>
                            </span>
                        @else
                            <span class="eval-badge-pending">Belum selesai</span>
                        @endif

                        <a href="{{ route('umkm.kesepakatan.evaluasi.create', $item['agreement']) }}" class="eval-btn-primary">
                            {{ $item['evaluation'] ? 'Lihat Evaluasi' : 'Evaluasi' }}
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    const candidates = @json($previewCandidates);
    const otherOrder = @json($previewOthers);
    if (!candidates || !candidates.maddie) return;

    let activeKey = 'maddie';
    let currentRating = candidates[activeKey].rating ?? 5;

    const stars = document.querySelectorAll('.preview-star');
    const label = document.getElementById('preview-rating-label');
    const comment = document.getElementById('preview-comment');
    const submitBtn = document.getElementById('preview-submit-btn');
    const toast = document.getElementById('preview-toast');
    const errorBox = document.getElementById('preview-error');
    const othersList = document.getElementById('preview-others-list');
    const activeInitials = document.getElementById('active-initials');
    const activeName = document.getElementById('active-name');
    const activeMeta = document.getElementById('active-meta');
    const activeStatus = document.getElementById('active-status');
    const labels = { 1: 'Sangat kurang', 2: 'Kurang', 3: 'Cukup', 4: 'Baik', 5: 'Sangat baik' };

    const miniStarSvg = `<svg width="12" height="12" viewBox="0 0 24 24" fill="#f59e0b"><path d="M12 2.6c.45 0 .87.25 1.08.66l2.38 4.82 5.32.77c.45.07.82.38.96.81.14.43.02.9-.3 1.21l-3.85 3.75.91 5.3c.08.45-.11.9-.48 1.16-.37.27-.86.3-1.26.09L12 18.3l-4.76 2.5c-.4.21-.89.18-1.26-.09-.37-.26-.56-.71-.48-1.16l.91-5.3-3.85-3.75c-.32-.31-.44-.78-.3-1.21.14-.43.51-.74.96-.81l5.32-.77 2.38-4.82c.21-.41.63-.66 1.08-.66z"/></svg>`;
    const doneSvg = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V4"/><path d="M4 5h14l-2.6 4.5L18 14H4"/></svg>`;

    function setRating(val) {
        const parsed = parseInt(val, 10);
        currentRating = Number.isNaN(parsed) ? 0 : Math.min(5, Math.max(0, parsed));
        stars.forEach((s) => {
            const n = parseInt(s.dataset.star, 10);
            s.classList.toggle('is-off', currentRating === 0 || n > currentRating);
        });
        if (label) {
            label.textContent = currentRating > 0
                ? `${currentRating} · ${labels[currentRating] ?? ''}`
                : 'Belum dipilih';
        }
        if (errorBox && currentRating > 0) {
            errorBox.classList.add('eval-hidden');
        }
    }

    function renderOthersList() {
        if (!othersList) return;
        othersList.innerHTML = otherOrder.filter((k) => candidates[k]).map((key) => {
            const row = candidates[key];
            const activeClass = key === activeKey ? 'is-active' : '';
            const badge = row.completed
                ? `<span class="eval-other-rating">${miniStarSvg}<span>${row.rating}</span></span>`
                : '<span class="eval-badge-pending">Belum selesai</span>';

            return `
                <button type="button" data-preview-key="${key}" class="eval-other-item preview-other-item ${activeClass}">
                    <div class="eval-other-avatar">${row.initials}</div>
                    <div class="eval-other-body">
                        <div class="eval-other-top">
                            <span class="eval-other-name">${row.name}</span>
                            ${badge}
                        </div>
                        <div class="eval-other-project">${row.project}</div>
                    </div>
                </button>
            `;
        }).join('');

        othersList.querySelectorAll('.preview-other-item').forEach((btn) => {
            btn.addEventListener('click', () => selectCandidate(btn.dataset.previewKey));
        });
    }

    function selectCandidate(key) {
        if (!candidates[key]) return;
        activeKey = key;
        const row = candidates[key];
        if (activeInitials) activeInitials.textContent = row.initials;
        if (activeName) activeName.textContent = row.name;
        if (activeMeta) activeMeta.textContent = `${row.project} · ${row.code} · ${row.period}`;
        if (activeStatus) {
            activeStatus.className = row.completed ? 'eval-badge-done' : 'eval-badge-pending';
            activeStatus.innerHTML = row.completed
                ? `${doneSvg}<span>Selesai</span>`
                : '<span>Belum selesai</span>';
        }
        if (comment) comment.value = row.comment ?? '';
        setRating(row.rating ?? 0);
        renderOthersList();
    }

    stars.forEach((btn) => btn.addEventListener('click', () => setRating(btn.dataset.star)));

    if (submitBtn) {
        submitBtn.addEventListener('click', () => {
            if (currentRating < 1) {
                errorBox?.classList.remove('eval-hidden');
                return;
            }
            toast?.classList.remove('eval-hidden');
        });
    }

    setRating(currentRating);
    renderOthersList();
})();
</script>
@endpush