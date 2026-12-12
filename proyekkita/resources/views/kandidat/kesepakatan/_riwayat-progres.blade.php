{{--
    [PBI-29 / BR-29-11] Riwayat Progres (baca saja): seluruh laporan kesepakatan, terbaru di atas.
    Variabel: $history (ProgressUpdateService::present).
    Catatan ditampilkan lewat {{ }} sehingga di-escape (BR-29-12).
--}}
<section class="card" dusk="riwayat-progres">
    <div class="ch">
        <i data-lucide="history" class="ic" width="18" height="18"></i>
        <h3>Riwayat Progres</h3>
        <span class="r sub" dusk="jumlah-pembaruan">{{ count($history) }} pembaruan</span>
    </div>

    <div class="tl rv-list">
        @foreach ($history as $index => $item)
            <div class="it {{ $index === 0 ? 'g' : '' }} rv-item" dusk="laporan-{{ $loop->iteration }}">
                <div class="t1">
                    Progres {{ $item['percentage'] }}%
                </div>

                @if ($item['reportedAt'])
                    <div class="t2" dusk="waktu-laporan-{{ $loop->iteration }}">{{ $item['reportedAt'] }}</div>
                @endif

                <div class="t3" dusk="catatan-laporan-{{ $loop->iteration }}">{{ $item['note'] }}</div>
            </div>
        @endforeach
    </div>

    @if (count($history) === 0)
        <p class="sub" dusk="riwayat-kosong">Belum ada pembaruan progres.</p>
    @endif
</section>
