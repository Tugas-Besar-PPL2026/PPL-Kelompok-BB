{{--
    [PBI-29 / BR-29-11, PBI-30 / BR-30-05 s.d. 07, BR-30-09] Riwayat Progres Pekerjaan (baca saja):
    progres terkini + daftar laporan kesepakatan, terbaru di atas, dipaginasi per
    ProgressUpdateService::HISTORY_PER_PAGE. Dipakai kandidat (PBI-29) dan UMKM (PBI-30, lewat
    kesepakatan/_detail.blade.php).

    Variabel (dari ProgressUpdateService::page()):
    - $history        : laporan pada halaman saat ini (present())
    - $paginator       : LengthAwarePaginator (historyPaginated())
    - $percentage      : progres terkini keseluruhan (bukan hanya halaman ini)
    - $lastReportedAt  : waktu laporan terakhir, atau null
    - $hasHistory      : ada/tidaknya laporan sama sekali

    Catatan ditampilkan lewat {{ }} sehingga di-escape (BR-29-12).
--}}
<section class="card" dusk="riwayat-progres">
    <div class="ch">
        <i data-lucide="history" class="ic" width="18" height="18"></i>
        <h3>Riwayat Progres Pekerjaan</h3>
        <span class="r sub" dusk="jumlah-pembaruan">{{ $paginator->total() }} pembaruan &middot; urut terbaru</span>
    </div>

    @if ($hasHistory)
        <div class="mt8" dusk="progres-terkini">
            <div class="between">
                <span class="b" dusk="progres-terkini-persen">Progres terkini {{ $percentage }}%</span>
                @if ($lastReportedAt)
                    <span class="sub" dusk="progres-terkini-waktu">diperbarui {{ $lastReportedAt }}</span>
                @endif
            </div>
            <div class="prog mt8"><i style="width: {{ $percentage }}%"></i></div>
        </div>
    @endif

    <div class="tl rv-list mt16">
        @foreach ($history as $index => $item)
            <div class="it {{ $paginator->currentPage() === 1 && $index === 0 ? 'g' : '' }} rv-item" dusk="laporan-{{ $loop->iteration }}">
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
        @if ($paginator->total() === 0)
            <p class="sub" dusk="riwayat-kosong">Belum ada pembaruan progres.</p>
        @else
            <p class="sub" dusk="riwayat-halaman-kosong">
                Tidak ada laporan pada halaman ini.
                <a href="{{ $paginator->url(1) }}#detail-kesepakatan" dusk="riwayat-ke-halaman-pertama">Kembali ke halaman pertama</a>.
            </p>
        @endif
    @endif

    @if ($paginator->hasPages())
        <div class="pager" dusk="pager-riwayat-progres">
            <span>
                Halaman {{ $paginator->currentPage() }}
                dari {{ $paginator->lastPage() }}
                &middot; {{ $paginator->total() }} laporan
            </span>

            <span class="row">
                @if ($paginator->onFirstPage())
                    <span class="btn o sm dis">Sebelumnya</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}#detail-kesepakatan" class="btn o sm" dusk="riwayat-sebelumnya">Sebelumnya</a>
                @endif

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}#detail-kesepakatan" class="btn o sm" dusk="riwayat-berikutnya">Berikutnya</a>
                @else
                    <span class="btn o sm dis">Berikutnya</span>
                @endif
            </span>
        </div>
    @endif
</section>
