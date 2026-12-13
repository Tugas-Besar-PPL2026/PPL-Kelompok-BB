{{--
    [PBI-39 / PBI-40] Riwayat & Evaluasi (Kandidat).
    Variabel:
- $tab      : tab aktif ('proyek' | 'evaluasi')
- $counts   : jumlah per tab
- $stats    : kartu ringkasan (averageRating, evaluationCount, completedCount, latestTitle, latestMonth)
- $projects : LengthAwarePaginator untuk tab 'proyek' (hanya diisi bila $tab === 'proyek')
- $given    : LengthAwarePaginator untuk tab 'evaluasi' (hanya diisi bila $tab === 'evaluasi')
--}}
@extends('layouts.app')

@section('title', 'Riwayat & Evaluasi')

@push('styles')
    @include('kandidat.riwayat._gaya')
@endpush

@section('content')
    @php
        $avgRating = $stats['averageRating'] ?? null;
        $evalCount = (int) ($stats['evaluationCount'] ?? 0);
        $completedCount = (int) ($stats['completedCount'] ?? 0);
    @endphp

    <div class="ph">
        <div>
            <h1>Riwayat Pengalaman Kerja</h1>
            <p>Rekam jejak proyek yang telah Anda selesaikan beserta penilaian dari UMKM.</p>
        </div>
    </div>

    <div class="grid g3 stats mb16">
        <div class="stat" dusk="metrik-rata-rata">
            <div class="l">Rata-rata penilaian</div>
            <div class="v num" dusk="nilai-rata-rata">
                @if ($avgRating !== null && $evalCount > 0)
                    @php $filled = (int) round((float) $avgRating); @endphp
                    {{ number_format((float) $avgRating, 1, ',', '.') }}
                    <span class="star" aria-hidden="true">{!! str_repeat('★', $filled) !!}<span class="off">{!! str_repeat('★', 5 - $filled) !!}</span></span>
                @else
                    Belum ada penilaian
                @endif
            </div>
            <div class="s" dusk="jumlah-evaluasi">
                @if ($avgRating !== null && $evalCount > 0)
                    dari {{ $evalCount }} evaluasi ({{ $evalCount }} evaluasi UMKM)
                @else
                    Belum ada penilaian — belum ada evaluasi
                @endif
            </div>
        </div>

        <div class="stat" dusk="metrik-proyek-selesai">
            <div class="l">Proyek selesai</div>
            <div class="v num" dusk="nilai-proyek-selesai">{{ $completedCount }}</div>
            <div class="s">melalui ProyekKita</div>
        </div>

        <div class="stat" dusk="metrik-pengalaman-terbaru">
            <div class="l">Pengalaman terbaru</div>
            <div class="v" dusk="nilai-pengalaman-terbaru">{{ $stats['latestMonth'] ?? '-' }}</div>
            <div class="s">{{ $stats['latestTitle'] ?? 'belum ada proyek selesai' }}</div>
        </div>
    </div>

    <nav class="tabs" dusk="tab-riwayat" aria-label="Riwayat & Evaluasi">
        @foreach (\App\Services\CandidateHistoryService::TABS as $key => $label)
            <a
                href="{{ route('kandidat.riwayat.index', ['tab' => $key]) }}"
                class="{{ $tab === $key ? 'on' : '' }}"
                dusk="tab-{{ $key }}"
                @if ($tab === $key) aria-current="page" @endif
            >
                {{ $label }}
                <span>{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    @php $paginator = $tab === 'proyek' ? $projects : $given; @endphp

    @if ($paginator->isEmpty())
        @if ($paginator->total() === 0)
            @if ($tab === 'proyek')
                <div class="card mt16" dusk="riwayat-proyek-kosong">
                    <div class="b">Belum ada proyek yang selesai.</div>
                    <div class="sub mt8">
                        Riwayat akan muncul setelah proyek Anda selesai.
                        <a href="{{ route('kandidat.kesepakatan.index') }}" dusk="ke-kesepakatan-progres">Lihat Kesepakatan &amp; Progres</a>.
                    </div>
                </div>
            @else
                <div class="card mt16" dusk="riwayat-evaluasi-kosong">
                    <div class="b">Belum ada evaluasi yang Anda berikan.</div>
                    <div class="sub mt8">Evaluasi untuk UMKM dapat diberikan setelah kesepakatan pekerjaan berstatus Selesai.</div>
                </div>
            @endif
        @else
            <div class="card mt16" dusk="riwayat-halaman-kosong">
                <div class="sub">
                    Tidak ada proyek pada halaman ini.
                    <a href="{{ $paginator->url(1) }}" dusk="riwayat-ke-halaman-pertama">Kembali ke halaman pertama</a>.
                </div>
            </div>
        @endif
    @else
        @foreach ($paginator as $item)
            @include('kandidat.riwayat._kartu-pengalaman', ['item' => $item, 'index' => $loop->iteration])
        @endforeach

        @include('kandidat.riwayat._pager', ['paginator' => $paginator])
    @endif
@endsection