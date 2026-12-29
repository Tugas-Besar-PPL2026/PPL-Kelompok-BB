{{--
    [PBI-32] Riwayat Versi (tabel, baca saja). Variabel: $history (SubmissionService::present, terbaru di atas).
--}}
<section class="card" dusk="riwayat-versi-umkm">
    <div class="ch">
        <i data-lucide="history" class="ic" width="18" height="18"></i>
        <h3>Riwayat Versi</h3>
    </div>

    @if (count($history) === 0)
        <p class="sub" dusk="riwayat-kosong-umkm">Belum ada hasil pekerjaan yang diserahkan.</p>
    @else
        <div class="tr-history">
            <table class="tr-table" aria-label="Riwayat versi hasil pekerjaan">
                <thead>
                    <tr><th>Versi</th><th>Diserahkan</th><th>Status</th><th>Catatan UMKM</th></tr>
                </thead>
                <tbody>
                    @foreach ($history as $item)
                        <tr dusk="baris-versi-{{ $item['version'] }}">
                            <td>
                                <b>Versi {{ $item['version'] }}</b>
                                @if ($loop->first)
                                    <div class="sub">Terbaru</div>
                                @else
                                    <details class="tr-archive" dusk="arsip-{{ $item['version'] }}">
                                        <summary>Detail<span class="sr"> versi {{ $item['version'] }}</span></summary>
                                        <p>{{ $item['description'] }}</p>
                                        @if ($item['fileUrl'])
                                            <a href="{{ $item['fileUrl'] }}" target="_blank" rel="noopener noreferrer">{{ $item['fileName'] }} · {{ $item['fileSize'] }}</a>
                                        @elseif ($item['hasFile'])
                                            <span>Berkas tidak tersedia</span>
                                        @endif
                                        @if ($item['link'])
                                            <a href="{{ $item['link'] }}" target="_blank" rel="noopener noreferrer">Buka tautan versi {{ $item['version'] }}</a>
                                        @endif
                                    </details>
                                @endif
                            </td>
                            <td><span class="tr-mobile-label" aria-hidden="true">Diserahkan </span>{{ $item['submittedAt'] ?? '–' }}</td>
                            <td><span class="bd {{ $item['statusBadge'] }}" dusk="status-baris-{{ $item['version'] }}">{{ $item['statusLabel'] }}</span></td>
                            <td class="nt" dusk="catatan-baris-{{ $item['version'] }}">
                                <b class="tr-mobile-label" aria-hidden="true">Catatan UMKM</b>
                                @if (mb_strlen($item['note'] ?? '') > 300)
                                    <details class="tr-long-note">
                                        <summary><span class="tr-note-preview">{{ mb_substr($item['note'], 0, 120) }}… </span><span class="tr-expand">Baca catatan lengkap</span><span class="tr-collapse">Ringkas catatan</span></summary>
                                        <p>{{ $item['note'] }}</p>
                                    </details>
                                @else
                                    <span>{{ $item['note'] ?? '–' }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
