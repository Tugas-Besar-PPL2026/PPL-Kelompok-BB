{{--
    [PBI-23] Tombol Tutup Proyek dan modal konfirmasinya (mockup 4.5.21).
    Dipanggil dari index.blade.php untuk kartu berstatus Dipublikasikan. Variabel: $project (dengan accepted_count dan undecided_count).
--}}
@php
    $dialogId = 'tutup-proyek-'.$project->id;
    $accepted = (int) $project->accepted_count;
    $undecided = (int) $project->undecided_count;
    $kuotaPenuh = $accepted >= $project->quota;
@endphp

<button type="button" class="btn r sm" data-tutup-open="{{ $dialogId }}" dusk="tutup-proyek-{{ $project->id }}">Tutup Proyek</button>

@push('modals')
    <div class="overlay" id="{{ $dialogId }}" data-tutup-overlay style="z-index:1000"
         role="dialog" aria-modal="true" aria-labelledby="{{ $dialogId }}-judul" dusk="modal-tutup-{{ $project->id }}">
        <div class="modal" style="width:520px">
            <div class="mh">
                <i data-lucide="lock" class="ic" width="22" height="22" style="color:var(--bad)"></i>
                <h3 id="{{ $dialogId }}-judul">Tutup Proyek?</h3>
                <button type="button" class="btn o sm" style="margin-left:auto" data-tutup-close aria-label="Tutup dialog" dusk="silang-tutup-{{ $project->id }}">
                    <i data-lucide="x" class="ic" width="16" height="16"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('umkm.proyek.tutup', $project) }}" data-tutup-form>
                @csrf
                @method('PATCH')

                <div class="mb">
                    <div class="al {{ $kuotaPenuh ? 'ok' : 'warn' }}" dusk="kuota-tutup-{{ $project->id }}">
                        <i data-lucide="{{ $kuotaPenuh ? 'circle-check' : 'triangle-alert' }}" class="ic" width="19" height="19"></i>
                        <div>
                            <strong>{{ $kuotaPenuh ? 'Kuota kandidat sudah terpenuhi' : 'Kuota kandidat belum terpenuhi' }}</strong><br>
                            {{ $accepted }} dari {{ $project->quota }} kandidat telah diterima untuk proyek ini.
                        </div>
                    </div>

                    <ul style="margin:16px 0 0;padding-left:18px;line-height:1.7;color:var(--ink2)" dusk="akibat-tutup-{{ $project->id }}">
                        <li>Proyek tidak lagi tampil di Eksplor Proyek dan tidak menerima lamaran baru.</li>
                        <li>Kesepakatan pekerjaan yang sudah berjalan tidak terpengaruh.</li>
                        <li>{{ $undecided }} pelamar yang belum diputuskan akan menerima notifikasi bahwa proyek telah ditutup.</li>
                    </ul>

                    <div class="fl" style="margin-top:16px">
                        <label for="{{ $dialogId }}-alasan">Alasan penutupan <i>*</i></label>
                        <div class="in">
                            <select id="{{ $dialogId }}-alasan" name="alasan" data-tutup-alasan dusk="alasan-tutup-{{ $project->id }}">
                                <option value="">Pilih alasan penutupan</option>
                                @foreach (\App\Services\ProjectService::CLOSE_REASONS as $alasan)
                                    <option value="{{ $alasan }}">{{ $alasan }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="mf">
                    <button type="button" class="btn o" data-tutup-close dusk="batal-tutup-{{ $project->id }}">Batal</button>
                    <button type="submit" class="btn rf" disabled data-tutup-submit dusk="konfirmasi-tutup-{{ $project->id }}">Tutup Proyek</button>
                </div>
            </form>
        </div>
    </div>
@endpush

@once
    @push('scripts')
        <script>
        (() => {
            const tutupModal = (overlay) => {
                overlay.classList.remove('show');
                const form = overlay.querySelector('form[data-tutup-form]');
                form.reset();
                form.querySelector('[data-tutup-submit]').disabled = true;
            };

            document.addEventListener('click', (event) => {
                const opener = event.target.closest('[data-tutup-open]');
                if (opener) {
                    document.getElementById(opener.dataset.tutupOpen)?.classList.add('show');
                    return;
                }

                const closer = event.target.closest('[data-tutup-close]');
                if (closer) {
                    tutupModal(closer.closest('.overlay'));
                }
            });

            // AC-03: tombol Tutup Proyek di modal baru aktif setelah alasan dipilih.
            document.addEventListener('change', (event) => {
                if (event.target.matches('[data-tutup-alasan]')) {
                    event.target.closest('form').querySelector('[data-tutup-submit]').disabled = event.target.value === '';
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    document.querySelectorAll('.overlay.show[data-tutup-overlay]').forEach(tutupModal);
                }
            });

            // Cegah klik ganda saat permintaan dikirim.
            document.addEventListener('submit', (event) => {
                const form = event.target.closest('form[data-tutup-form]');
                if (form) {
                    setTimeout(() => { form.querySelector('[data-tutup-submit]').disabled = true; });
                }
            });
        })();
        </script>
    @endpush
@endonce
