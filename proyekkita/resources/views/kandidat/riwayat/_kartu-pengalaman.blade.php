{{--
    [PBI-39] Satu kartu riwayat proyek selesai, dipakai kedua tab halaman Riwayat & Evaluasi.
    Variabel: $item (CandidateHistoryService::row()), $index (nomor urut untuk atribut dusk).
--}}
<article class="card mt16" dusk="pengalaman-{{ $index }}">
    <div class="tags">
        <span class="bd ok"><i data-lucide="flag" class="ic" width="13" height="13"></i>Selesai</span>
        <span class="ks-code" dusk="kode-pengalaman-{{ $index }}">{{ $item['code'] }}</span>
        <span class="sub">{{ $item['period'] }}</span>
    </div>

    <h3 class="mt8" dusk="judul-pengalaman-{{ $index }}">{{ $item['title'] }}</h3>
    <div class="sub" dusk="info-pengalaman-{{ $index }}">{{ $item['category'] }} &middot; {{ $item['umkmName'] }}</div>

    @if ($item['evaluation'])
        @php $filled = (int) round($item['evaluation']['rating']); @endphp
        <div class="rh-eval mt16" dusk="evaluasi-pengalaman-{{ $index }}">
            <span class="star" aria-hidden="true">{!! str_repeat('★', $filled) !!}<span class="off">{!! str_repeat('★', 5 - $filled) !!}</span></span>
            <b>{{ $item['evaluation']['rating'] }}</b>
            <span class="sub">&middot; penilaian {{ $item['labelPenilai'] }}</span>
            @if (filled($item['evaluation']['comment']))
                <p class="mt8" dusk="komentar-pengalaman-{{ $index }}">&ldquo;{{ $item['evaluation']['comment'] }}&rdquo;</p>
            @endif
        </div>
    @else
        <p class="sub mt16" dusk="evaluasi-kosong-{{ $index }}">Belum dinilai.</p>
    @endif
</article>
