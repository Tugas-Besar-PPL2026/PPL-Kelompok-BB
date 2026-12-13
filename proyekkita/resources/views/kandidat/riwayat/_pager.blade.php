{{-- [PBI-39 / BR-39-12] Paginasi daftar riwayat (10/halaman). Variabel: $paginator. --}}
@if ($paginator->hasPages())
    <div class="pager mt16" dusk="pager-riwayat">
        <span>
            Halaman {{ $paginator->currentPage() }}
            dari {{ $paginator->lastPage() }}
            &middot; {{ $paginator->total() }} proyek
        </span>

        <span class="row">
            @if ($paginator->onFirstPage())
                <span class="btn o sm dis">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn o sm" dusk="riwayat-sebelumnya">Sebelumnya</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn o sm" dusk="riwayat-berikutnya">Berikutnya</a>
            @else
                <span class="btn o sm dis">Berikutnya</span>
            @endif
        </span>
    </div>
@endif
