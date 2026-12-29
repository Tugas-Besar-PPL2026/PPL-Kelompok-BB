{{--
    [PBI-32 / FR-15] Halaman Tinjau Hasil Pekerjaan (UMKM), Figma frame 25.
    Variabel (SubmissionReviewService::page): $agreement, $project, $code, $candidateName, $stages, $latest, $latestModel,
    $history, $revision, $decision.
    Ketentuan 1 berkas per versi (keputusan K-1 PBI-31): panel versi menampilkan paling banyak satu berkas.
--}}
@extends('layouts.app')
@section('title', 'Tinjau Hasil Pekerjaan')

@push('styles')
@include('kesepakatan._gaya')
@endpush

@section('content')
    <div class="ps-page" dusk="halaman-tinjau">
        <nav class="crumb" aria-label="Lokasi halaman">
            <a href="{{ route('umkm.kesepakatan.index') }}">Kesepakatan &amp; Progres</a>
            <i data-lucide="chevron-right" class="ic" width="13" height="13"></i>
            @if ($agreement->status === \App\Enums\AgreementStatus::Draft)
                <span>{{ \App\Support\AgreementPresenter::code($agreement) }}</span>
            @else
                <a dusk="kembali-kesepakatan" href="{{ route('umkm.kesepakatan.show', $agreement) }}#detail-kesepakatan">{{ \App\Support\AgreementPresenter::code($agreement) }}</a>
            @endif
            <i data-lucide="chevron-right" class="ic" width="13" height="13"></i>
            <span>Tinjau Hasil</span>
        </nav>
        <div class="ph">
            <div>
                <h1>Tinjau Hasil Pekerjaan</h1>
                <p>{{ $decision['canDecide'] ? 'Periksa versi terbaru, lalu setujui hasil atau tulis catatan revisi.' : 'Lihat status penyerahan dan riwayat keputusan untuk kesepakatan ini.' }}</p>
            </div>
        </div>

        <section class="card" dusk="ringkasan-tinjau">
            <div class="ps-head">
                <span class="ps-code">{{ \App\Support\AgreementPresenter::code($agreement) }}</span>
                <span class="bd {{ $agreement->status->badge() }}" dusk="status-kesepakatan">{{ $agreement->status->label() }}</span>
                @if ($latest)
                    <span class="bd {{ $latest['statusBadge'] }}" dusk="status-versi-terbaru">Versi {{ $latest['version'] }} · {{ $latest['statusLabel'] }}</span>
                @endif
            </div>
            <h2 class="ps-title" dusk="judul-proyek">{{ $project?->title }}</h2>
            <div class="sub">bersama {{ $candidateName }}</div>
            @include('kesepakatan._tahapan')
        </section>

        <div class="grid g21 ps-grid">
            <div>
                @if ($decision['canDecide'] && mb_strlen($latest['description'] ?? '') > 500)
                    <a class="tr-jump" href="#panel-keputusan">Ke panel keputusan</a>
                @endif
                @include('umkm.kesepakatan._versi-terbaru')
            </div>
            <div>@include('umkm.kesepakatan._keputusan')</div>
        </div>
        <div class="mt16">
            @include('umkm.kesepakatan._riwayat-tabel')
        </div>
    </div>
@endsection
