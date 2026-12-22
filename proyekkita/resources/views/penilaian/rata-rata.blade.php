@extends('layouts.app')

@php
    $isUmkm = ($role ?? 'kandidat') === 'umkm';
    $pageTitle = $isUmkm ? 'Rata-Rata Penilaian UMKM' : 'Riwayat Pengalaman Kerja';
    $pageSubtitle = $isUmkm
        ? 'Rekap rata-rata penilaian dan ulasan yang diterima dari kandidat atas proyek selesai.'
        : 'Rekam jejak proyek yang telah Anda selesaikan beserta penilaian dari UMKM.';

    $summaryData = $summary ?? [];
    $avgRating = (float) ($summaryData['average_rating'] ?? $summaryData['avg_rating'] ?? 0);
    $totalEvaluations = (int) ($summaryData['total_evaluations'] ?? $summaryData['total_count'] ?? 0);
    $completedCount = (int) ($summaryData['completed_projects'] ?? 0);
    $latestLabel = $summaryData['latest_label'] ?? '-';
    $latestSub = $summaryData['latest_sub'] ?? ($isUmkm ? 'Belum ada evaluasi diterima' : 'Belum ada proyek selesai');

    $projectHistory = collect($projectHistory ?? []);
    $givenEvaluations = collect($givenEvaluations ?? []);
    $receivedEvaluations = collect($receivedEvaluations ?? []);

    $activeTab = request('tab', 'projects');
    if ($isUmkm && $activeTab === 'projects') {
        $activeTab = 'received';
    }

    $starsRounded = (int) round($avgRating);
@endphp

@section('title', $pageTitle . ' - ProyekKita')

@section('content')
    <div class="pbi40-wrap">
        <div class="pbi40-head">
            <h1>{{ $pageTitle }}</h1>
            <p>{{ $pageSubtitle }}</p>
        </div>

        {{-- 3 Stat Cards --}}
        <div class="pbi40-stats">
            <div class="pbi40-stat">
                <div class="pbi40-stat-label">Rata-rata penilaian</div>
                @if ($totalEvaluations > 0)
                    <div class="pbi40-stat-row">
                        <span class="pbi40-stat-val">{{ number_format($avgRating, 1, ',', '.') }}</span>
                        <span class="pbi40-stars" aria-label="Rating {{ number_format($avgRating, 1) }} dari 5">
                            @for ($i = 1; $i <= 5; $i++)
                                <svg class="pbi40-star {{ $i <= $starsRounded ? 'on' : '' }}" viewBox="0 0 24 24">
                                    <path d="M12 2.75l2.86 5.8 6.4.93-4.63 4.51 1.09 6.37L12 17.34l-5.72 3.01 1.09-6.37-4.63-4.51 6.4-.93L12 2.75z" />
                                </svg>
                            @endfor
                        </span>
                    </div>
                    <div class="pbi40-stat-sub">
                        {{ $isUmkm ? "dari {$totalEvaluations} evaluasi kandidat" : "dari {$totalEvaluations} evaluasi UMKM" }}
                    </div>
                @else
                    <div class="pbi40-stat-row">
                        <span class="pbi40-stat-val muted">Belum ada penilaian</span>
                    </div>
                    <div class="pbi40-stat-sub">
                        {{ $isUmkm ? 'Belum ada evaluasi kandidat' : 'Belum ada evaluasi UMKM' }}
                    </div>
                @endif
            </div>

            <div class="pbi40-stat">
                <div class="pbi40-stat-label">{{ $isUmkm ? 'Evaluasi diterima' : 'Proyek selesai' }}</div>
                <div class="pbi40-stat-val">{{ $isUmkm ? $totalEvaluations : $completedCount }}</div>
                <div class="pbi40-stat-sub">melalui ProyekKita</div>
            </div>

            <div class="pbi40-stat">
                <div class="pbi40-stat-label">{{ $isUmkm ? 'Penilaian terbaru' : 'Pengalaman terbaru' }}</div>
                <div class="pbi40-stat-val {{ $latestLabel === '-' ? 'muted' : '' }}">{{ $latestLabel }}</div>
                <div class="pbi40-stat-sub">{{ $latestSub }}</div>
            </div>
        </div>

        @if ($isUmkm)
            <div class="pbi40-list">
                @forelse ($receivedEvaluations as $item)
                    @php
                        $r = (int) ($item['rating'] ?? 0);
                        $comment = $item['comment'] ?? '';
                    @endphp
                    <article class="pbi40-card">
                        <div class="pbi40-card-top">
                            <span class="pbi40-badge ok">Selesai</span>
                            @if (!empty($item['period']))
                                <span class="pbi40-period">{{ $item['period'] }}</span>
                            @endif
                        </div>
                        <h3 class="pbi40-title">{{ $item['project_title'] ?? 'Proyek Kesepakatan' }}</h3>
                        <div class="pbi40-partner">{{ $item['reviewer_name'] ?? 'Kandidat' }}</div>

                        <div class="pbi40-quote-box">
                            <div class="pbi40-quote-head">
                                <span class="pbi40-stars sm">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <svg class="pbi40-star {{ $i <= $r ? 'on' : '' }}" viewBox="0 0 24 24">
                                            <path d="M12 2.75l2.86 5.8 6.4.93-4.63 4.51 1.09 6.37L12 17.34l-5.72 3.01 1.09-6.37-4.63-4.51 6.4-.93L12 2.75z" />
                                        </svg>
                                    @endfor
                                </span>
                                <span class="pbi40-score">{{ $r }}</span>
                                <span class="pbi40-from">&middot; penilaian dari kandidat</span>
                            </div>
                            @if ($comment !== '')
                                <p class="pbi40-quote">&ldquo;{{ $comment }}&rdquo;</p>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="pbi40-empty">Belum ada penilaian dari kandidat.</div>
                @endforelse
            </div>
        @else
            {{-- Tabs Kandidat --}}
            <div class="pbi40-tabs" role="tablist">
                <button type="button"
                        class="pbi40-tab {{ $activeTab === 'projects' ? 'active' : '' }}"
                        data-tab="projects"
                        role="tab"
                        aria-selected="{{ $activeTab === 'projects' ? 'true' : 'false' }}">
                    <span>Riwayat Proyek</span>
                    <span class="pbi40-tab-count">{{ $projectHistory->count() }}</span>
                </button>
                <button type="button"
                        class="pbi40-tab {{ $activeTab === 'given' ? 'active' : '' }}"
                        data-tab="given"
                        role="tab"
                        aria-selected="{{ $activeTab === 'given' ? 'true' : 'false' }}">
                    <span>Evaluasi yang Saya Berikan</span>
                    <span class="pbi40-tab-count">{{ $givenEvaluations->count() }}</span>
                </button>
            </div>

            {{-- Tab 1: Riwayat Proyek --}}
            <div class="pbi40-panel {{ $activeTab === 'projects' ? 'active' : '' }}" data-panel="projects">
                <div class="pbi40-list">
                    @forelse ($projectHistory as $item)
                        @php
                            $r = (int) ($item['rating'] ?? 0);
                            $comment = $item['comment'] ?? '';
                        @endphp
                        <article class="pbi40-card">
                            <div class="pbi40-card-top">
                                <span class="pbi40-badge ok">
                                    <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1zM4 22v-7" />
                                    </svg>
                                    Selesai
                                </span>
                                @if (!empty($item['period']))
                                    <span class="pbi40-period">{{ $item['period'] }}</span>
                                @endif
                            </div>
                            <h3 class="pbi40-title">{{ $item['project_title'] ?? 'Proyek Kesepakatan' }}</h3>
                            <div class="pbi40-partner">{{ $item['umkm_name'] ?? 'UMKM Mitra' }}</div>

                            <div class="pbi40-quote-box">
                                <div class="pbi40-quote-head">
                                    <span class="pbi40-stars sm">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <svg class="pbi40-star {{ $i <= $r ? 'on' : '' }}" viewBox="0 0 24 24">
                                                <path d="M12 2.75l2.86 5.8 6.4.93-4.63 4.51 1.09 6.37L12 17.34l-5.72 3.01 1.09-6.37-4.63-4.51 6.4-.93L12 2.75z" />
                                            </svg>
                                        @endfor
                                    </span>
                                    <span class="pbi40-score">{{ $r }}</span>
                                    <span class="pbi40-from">&middot; penilaian dari UMKM</span>
                                </div>
                                @if ($comment !== '')
                                    <p class="pbi40-quote">&ldquo;{{ $comment }}&rdquo;</p>
                                @endif
                            </div>
                        </article>
                    @empty
                        <div class="pbi40-empty">Belum ada riwayat pengalaman kerja yang tercatat.</div>
                    @endforelse
                </div>
            </div>

            {{-- Tab 2: Evaluasi yang Saya Berikan --}}
            <div class="pbi40-panel {{ $activeTab === 'given' ? 'active' : '' }}" data-panel="given">
                <div class="pbi40-list">
                    @forelse ($givenEvaluations as $item)
                        @php
                            $r = (int) ($item['rating'] ?? 0);
                            $comment = $item['comment'] ?? '';
                        @endphp
                        <article class="pbi40-card">
                            <div class="pbi40-card-top">
                                <span class="pbi40-badge info">Terkirim</span>
                                @if (!empty($item['created_at_label']))
                                    <span class="pbi40-period">{{ $item['created_at_label'] }}</span>
                                @endif
                            </div>
                            <h3 class="pbi40-title">{{ $item['project_title'] ?? 'Proyek Kesepakatan' }}</h3>
                            <div class="pbi40-partner">{{ $item['umkm_name'] ?? 'UMKM Mitra' }}</div>

                            <div class="pbi40-quote-box">
                                <div class="pbi40-quote-head">
                                    <span class="pbi40-stars sm">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <svg class="pbi40-star {{ $i <= $r ? 'on' : '' }}" viewBox="0 0 24 24">
                                                <path d="M12 2.75l2.86 5.8 6.4.93-4.63 4.51 1.09 6.37L12 17.34l-5.72 3.01 1.09-6.37-4.63-4.51 6.4-.93L12 2.75z" />
                                            </svg>
                                        @endfor
                                    </span>
                                    <span class="pbi40-score">{{ $r }}</span>
                                    <span class="pbi40-from">&middot; evaluasi Anda</span>
                                </div>
                                @if ($comment !== '')
                                    <p class="pbi40-quote">&ldquo;{{ $comment }}&rdquo;</p>
                                @endif
                            </div>
                        </article>
                    @empty
                        <div class="pbi40-empty">Belum ada evaluasi yang Anda berikan.</div>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
@endsection

@push('styles')
<style>
    .pbi40-wrap { max-width: 1080px; }
    .pbi40-head { margin-bottom: 20px; }
    .pbi40-head h1 { margin: 0 0 4px; font-size: 28px; font-weight: 700; color: #0f172a; letter-spacing: -0.02em; }
    .pbi40-head p { margin: 0; font-size: 13.5px; color: #64748b; }

    .pbi40-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-bottom: 22px; }
    .pbi40-stat { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 16px 18px; }
    .pbi40-stat-label { font-size: 12px; color: #64748b; margin-bottom: 8px; }
    .pbi40-stat-row { display: flex; align-items: center; gap: 8px; }
    .pbi40-stat-val { font-size: 26px; font-weight: 700; color: #0f172a; line-height: 1.15; }
    .pbi40-stat-val.muted { color: #64748b; }
    .pbi40-stat-sub { font-size: 12px; color: #64748b; margin-top: 6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    .pbi40-stars { display: inline-flex; align-items: center; gap: 2px; }
    .pbi40-star { width: 17px; height: 17px; fill: #e2e8f0; }
    .pbi40-star.on { fill: #f59e0b; }
    .pbi40-stars.sm .pbi40-star { width: 14px; height: 14px; }

    .pbi40-tabs { display: flex; align-items: center; gap: 24px; border-bottom: 1px solid #e5e7eb; margin-bottom: 18px; }
    .pbi40-tab {
        appearance: none; background: transparent; border: 0; border-bottom: 2px solid transparent;
        padding: 10px 2px; margin-bottom: -1px; font-size: 13.5px; font-weight: 600; color: #64748b;
        display: inline-flex; align-items: center; gap: 7px; cursor: pointer;
    }
    .pbi40-tab.active { color: #2563eb; border-bottom-color: #2563eb; }
    .pbi40-tab-count {
        font-size: 11.5px; font-weight: 600; padding: 1px 7px; border-radius: 999px;
        background: #f1f5f9; color: #475569;
    }
    .pbi40-tab.active .pbi40-tab-count { background: #dbeafe; color: #2563eb; }

    .pbi40-panel { display: none; }
    .pbi40-panel.active { display: block; }

    .pbi40-list { display: flex; flex-direction: column; gap: 14px; }
    .pbi40-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 18px 20px; }
    .pbi40-card-top { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
    .pbi40-badge {
        display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; font-weight: 600;
        padding: 3px 9px; border-radius: 6px; border: 1px solid transparent;
    }
    .pbi40-badge.ok { background: #ecfdf5; color: #059669; border-color: #a7f3d0; }
    .pbi40-badge.info { background: #eff6ff; color: #2563eb; border-color: #bfdbfe; }
    .pbi40-period { font-size: 12px; color: #64748b; }
    .pbi40-title { margin: 0; font-size: 16px; font-weight: 700; color: #0f172a; }
    .pbi40-partner { font-size: 13px; color: #64748b; margin-top: 2px; }

    .pbi40-quote-box {
        margin-top: 14px; background: #f8fafc; border: 1px solid #eef2f6;
        border-radius: 10px; padding: 12px 14px;
    }
    .pbi40-quote-head { display: flex; align-items: center; gap: 6px; font-size: 12.5px; }
    .pbi40-score { font-weight: 700; color: #0f172a; }
    .pbi40-from { color: #64748b; }
    .pbi40-quote { margin: 6px 0 0; font-size: 13px; color: #334155; }

    .pbi40-empty {
        background: #fff; border: 1px solid #e5e7eb; border-radius: 12px;
        padding: 28px; text-align: center; color: #64748b; font-size: 13.5px;
    }

    @media (max-width: 820px) {
        .pbi40-stats { grid-template-columns: 1fr; }
    }
</style>
@endpush

@push('scripts')
<script>
    (() => {
        const tabs = document.querySelectorAll('.pbi40-tab[data-tab]');
        const panels = document.querySelectorAll('.pbi40-panel[data-panel]');
        if (!tabs.length || !panels.length) return;

        const activate = (key) => {
            tabs.forEach((t) => {
                const on = t.dataset.tab === key;
                t.classList.toggle('active', on);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            panels.forEach((p) => p.classList.toggle('active', p.dataset.panel === key));
        };

        tabs.forEach((t) => t.addEventListener('click', () => activate(t.dataset.tab)));
    })();
</script>
@endpush