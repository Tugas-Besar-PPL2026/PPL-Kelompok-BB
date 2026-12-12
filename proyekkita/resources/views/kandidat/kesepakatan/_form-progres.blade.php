{{--
    [PBI-29 / FR-13] Form Laporkan Progres Pekerjaan, atau kartu info bila kesepakatan tidak Aktif (A3).
    Variabel: $agreement, $percentage, $blockReason.
    Validasi utama tetap di server (ProgressUpdateRequest); pemeriksaan di browser hanya umpan balik cepat.
--}}
@php
    $maxNote = \App\Http\Requests\ProgressUpdateRequest::MAX_NOTE;
@endphp

<section class="card" dusk="kartu-progres">
    @if ($blockReason === null)
        <div class="ch">
            <i data-lucide="trending-up" class="ic" width="18" height="18"></i>
            <h3>Laporkan Progres Pekerjaan</h3>
        </div>

        @if ($errors->any())
            <div class="al bad mb16" dusk="galat-validasi">
                <i data-lucide="circle-alert" class="ic" width="19" height="19"></i>
                <div>Laporan progres belum dapat dikirim. Periksa kembali isian yang ditandai.</div>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('kandidat.kesepakatan.progres.store', $agreement) }}"
            id="form-progres"
            dusk="form-progres"
            novalidate
        >
            @csrf

            <div class="fl mb16">
                <label for="percentage">Persentase penyelesaian <span style="color:var(--bad)">*</span></label>
                <div style="display:flex;align-items:center;gap:12px">
                    <input
                        type="range"
                        id="percentage_range"
                        min="0"
                        max="100"
                        value="{{ old('percentage', $percentage) }}"
                        style="flex:1"
                        dusk="penggeser-persentase"
                    >
                    <div class="in @error('percentage') err @enderror" style="width:90px;flex:none">
                        <input
                            type="number"
                            id="percentage"
                            name="percentage"
                            min="0"
                            max="100"
                            value="{{ old('percentage', $percentage) }}"
                            dusk="input-persentase"
                        >
                        <span>%</span>
                    </div>
                </div>
                <div class="hint">{{ $hasHistory ? 'Sebelumnya '.$percentage.'%.' : 'Belum ada laporan sebelumnya.' }}</div>
                @error('percentage')
                    <div class="hint err" dusk="error-persentase">{{ $message }}</div>
                @enderror
            </div>

            <div class="fl">
                <label for="note">Catatan progres <span style="color:var(--bad)">*</span></label>
                <div class="in @error('note') err @enderror">
                    <textarea
                        id="note"
                        name="note"
                        rows="4"
                        dusk="catatan-progres"
                        placeholder="Jelaskan perkembangan pekerjaan yang sudah dilakukan."
                    >{{ old('note') }}</textarea>
                </div>
                <div class="ps-counter">
                    @error('note')
                        <div class="hint err" dusk="error-catatan">{{ $message }}</div>
                    @else
                        <div class="hint">&nbsp;</div>
                    @enderror
                    <div class="hint" dusk="hitung-catatan"><span id="pg-note-count">0</span>/{{ $maxNote }}</div>
                </div>
            </div>

            <div class="ps-actions">
                <button type="submit" class="btn p" id="btn-kirim-progres" dusk="kirim-progres">
                    <i data-lucide="send" class="ic" width="16" height="16"></i>
                    <span id="btn-kirim-label">Kirim Pembaruan Progres</span>
                </button>
            </div>
        </form>
    @else
        <div class="ch">
            <i data-lucide="trending-up" class="ic" width="18" height="18"></i>
            <h3>Laporkan Progres Pekerjaan</h3>
        </div>

        <div class="al info" dusk="info-progres">
            <i data-lucide="info" class="ic" width="19" height="19"></i>
            <div><b>{{ $blockReason }}</b></div>
        </div>
    @endif
</section>

@if ($blockReason === null)
    @push('scripts')
    <script>
    (() => {
        const form = document.getElementById('form-progres');
        if (!form) return;

        const MAX_NOTE = {{ $maxNote }};
        const range = document.getElementById('percentage_range');
        const number = document.getElementById('percentage');
        const note = document.getElementById('note');
        const count = document.getElementById('pg-note-count');
        const button = document.getElementById('btn-kirim-progres');
        const buttonLabel = document.getElementById('btn-kirim-label');

        range.addEventListener('input', () => { number.value = range.value; });
        number.addEventListener('input', () => { range.value = number.value; });

        // Penghitung karakter: dihitung per karakter (bukan byte), sama seperti server.
        const renderCount = () => { count.textContent = Array.from(note.value.trim()).length; };
        note.addEventListener('input', renderCount);
        renderCount();

        form.addEventListener('submit', () => {
            button.disabled = true;
            buttonLabel.textContent = 'Mengirim…';
        });
    })();
    </script>
    @endpush
@endif
