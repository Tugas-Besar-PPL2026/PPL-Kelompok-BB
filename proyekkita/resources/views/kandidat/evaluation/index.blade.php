@extends('layouts.app')

@section('title', 'Riwayat & Evaluasi')

@php
    $pendingItems = $pendingAgreements
        ?? $pendingEvaluations
        ?? $waitingEvaluations
        ?? $completedAgreements
        ?? $agreements
        ?? collect();

    $submittedItems = $submittedEvaluations
        ?? $evaluations
        ?? $historyEvaluations
        ?? $evaluatedAgreements
        ?? collect();

    $pendingItems = is_array($pendingItems) ? collect($pendingItems) : $pendingItems;
    $submittedItems = is_array($submittedItems) ? collect($submittedItems) : $submittedItems;
@endphp

@push('styles')
<style>
    .eval-idx-wrap {
        max-width: 1060px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .eval-idx-head h1 {
        margin: 0;
        font-size: 24px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.02em;
    }
    .eval-idx-head p {
        margin: 4px 0 0;
        font-size: 13px;
        color: #64748b;
    }

    .eval-sec {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }
    .eval-sec-title {
        margin: 0;
        font-size: 15px;
        font-weight: 600;
        color: #0f172a;
    }
    .eval-sec-sub {
        margin: 3px 0 16px;
        font-size: 12.5px;
        color: #64748b;
    }

    .eval-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 14px 0;
        border-top: 1px solid #f1f5f9;
    }
    .eval-item:first-of-type {
        border-top: 0;
        padding-top: 0;
    }
    @media (max-width: 720px) {
        .eval-item {
            flex-direction: column;
            align-items: flex-start;
        }
    }

    .eval-meta-top {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .eval-code {
        font-size: 11.5px;
        font-weight: 600;
        color: #64748b;
    }
    .eval-badge-done {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        background: #dcfce7;
        color: #15803d;
        font-size: 11px;
        font-weight: 500;
    }
    .eval-proj {
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        margin-top: 4px;
    }
    .eval-umkm {
        font-size: 12.5px;
        color: #64748b;
        margin-top: 2px;
    }

    .eval-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }
    .btn-eval {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 8px;
        background: #2563eb;
        color: #fff;
        font-size: 12.5px;
        font-weight: 500;
        text-decoration: none;
        white-space: nowrap;
    }
    .btn-eval:hover {
        background: #1d4ed8;
    }

    .eval-empty {
        font-size: 13px;
        color: #64748b;
        margin: 0;
    }
    .eval-stars {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        color: #f59e0b;
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
    }
    .eval-comment {
        margin: 6px 0 0;
        font-size: 13px;
        color: #334155;
    }
</style>
@endpush

@section('content')
    <div class="eval-idx-wrap">
        <div class="eval-idx-head">
            <h1>Riwayat &amp; Evaluasi</h1>
            <p>Kelola evaluasi untuk kesepakatan proyek yang telah selesai bersama UMKM mitra.</p>
        </div>

        <section class="eval-sec">
            <h2 class="eval-sec-title">Menunggu Evaluasi</h2>
            <p class="eval-sec-sub">Kesepakatan berstatus selesai yang belum kamu beri penilaian.</p>

            @forelse ($pendingItems as $item)
                @php
                    $agreement = data_get($item, 'agreement') ?? $item;
                    $agreementId = data_get($agreement, 'id');
                    $code = data_get($agreement, 'code')
                        ?? ('KSP-' . ($agreementId ?? '1'));
                    $title = data_get($agreement, 'project_title')
                        ?? data_get($agreement, 'project.title')
                        ?? 'Redesain Katalog Digital & Label Kemasan';
                    $umkm = data_get($agreement, 'umkm_name')
                        ?? data_get($agreement, 'project.umkmProfile.business_name')
                        ?? 'Sweet Crumbs Bakery';
                    $createUrl = ($agreementId && Route::has('kandidat.kesepakatan.evaluasi.create'))
                        ? route('kandidat.kesepakatan.evaluasi.create', $agreementId)
                        : '#';
                @endphp

                <div class="eval-item">
                    <div>
                        <div class="eval-meta-top">
                            <span class="eval-code">{{ $code }}</span>
                            <span class="eval-badge-done">
                                <i data-lucide="check" class="ic" width="12" height="12"></i>
                                <span>Selesai</span>
                            </span>
                        </div>
                        <div class="eval-proj">{{ $title }}</div>
                        <div class="eval-umkm">UMKM: {{ $umkm }}</div>
                    </div>

                    <div class="eval-actions">
                        <a href="{{ $createUrl }}" class="btn-eval">
                            <span>Beri Evaluasi</span>
                        </a>
                    </div>
                </div>
            @empty
                <p class="eval-empty">Tidak ada kesepakatan yang menunggu evaluasi.</p>
            @endforelse
        </section>

        <section class="eval-sec">
            <h2 class="eval-sec-title">Riwayat Evaluasi Terkirim</h2>
            <p class="eval-sec-sub">Daftar evaluasi UMKM yang sudah kamu kirimkan (bersifat permanen).</p>

            @forelse ($submittedItems as $eval)
                @php
                    $agreement = data_get($eval, 'agreement') ?? $eval;
                    $code = data_get($agreement, 'code') ?? ('KSP-' . (data_get($agreement, 'id') ?? ''));
                    $title = data_get($agreement, 'project_title')
                        ?? data_get($agreement, 'project.title')
                        ?? 'Proyek Mitra';
                    $umkm = data_get($agreement, 'umkm_name')
                        ?? data_get($agreement, 'project.umkmProfile.business_name')
                        ?? 'UMKM Mitra';
                    $rating = (int) data_get($eval, 'rating', 0);
                    $comment = data_get($eval, 'comment');
                @endphp

                <div class="eval-item">
                    <div>
                        <div class="eval-code">{{ $code }}</div>
                        <div class="eval-proj">{{ $title }}</div>
                        <div class="eval-umkm">UMKM: {{ $umkm }}</div>
                        @if ($comment)
                            <p class="eval-comment">{{ $comment }}</p>
                        @endif
                    </div>

                    <div class="eval-stars">
                        <i data-lucide="star" class="ic" width="15" height="15"></i>
                        <span>{{ $rating }}/5</span>
                    </div>
                </div>
            @empty
                <p class="eval-empty">Belum ada evaluasi UMKM yang dikirimkan.</p>
            @endforelse
        </section>
    </div>
@endsection