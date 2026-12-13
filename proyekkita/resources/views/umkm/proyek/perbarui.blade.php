{{-- [PBI-22 / FR-06] Ubah Proyek yang sudah dipublikasikan, mockup 4.5.17. Panel Pelamar yang Diberi Tahu dari PBI-42. --}}
@extends('layouts.app')
@section('title', 'Ubah Proyek')

@php
    $kode = 'PRJ-' . ($project->created_at?->format('Y') ?? now()->format('Y')) . '-' . str_pad($project->id, 3, '0', STR_PAD_LEFT);
    $tanggal = fn ($d) => $d?->locale('id')->translatedFormat('j M Y') ?? '-';

    // Nilai tersimpan, dipakai JavaScript untuk badge Diubah, teks "Sebelumnya", dan Ringkasan Perubahan.
    $asli = [
        'title' => ['label' => 'Judul proyek', 'nilai' => $project->title, 'tampil' => $project->title, 'material' => false],
        'category_id' => ['label' => 'Kategori', 'nilai' => (string) $project->category_id, 'tampil' => $project->category?->name, 'material' => false],
        'skills' => ['label' => 'Keterampilan', 'nilai' => $project->skills->pluck('id')->sort()->implode(','), 'tampil' => $project->skills->pluck('name')->implode(', '), 'material' => false],
        'description' => ['label' => 'Deskripsi pekerjaan', 'nilai' => $project->description, 'tampil' => $project->description, 'material' => true],
        'expected_output' => ['label' => 'Hasil yang diharapkan', 'nilai' => $project->expected_output, 'tampil' => $project->expected_output, 'material' => true],
        'application_deadline' => ['label' => 'Tenggat lamaran', 'nilai' => $project->application_deadline?->format('Y-m-d'), 'tampil' => $tanggal($project->application_deadline), 'material' => true],
        'target_completion_date' => ['label' => 'Target penyelesaian', 'nilai' => $project->target_completion_date?->format('Y-m-d'), 'tampil' => $tanggal($project->target_completion_date), 'material' => true],
        'quota' => ['label' => 'Kuota kandidat', 'nilai' => (string) $project->quota, 'tampil' => $project->quota . ' orang', 'material' => false],
    ];
@endphp

@section('content')
    <div class="ph">
        <div>
            <div class="crumb">
                <a href="{{ route('umkm.proyek.index') }}">Proyek Saya</a>
                <i data-lucide="chevron-right" class="ic" width="13" height="13"></i>
                <span>{{ $project->title }}</span>
                <i data-lucide="chevron-right" class="ic" width="13" height="13"></i>
                <span>Ubah</span>
            </div>
            <h1>Ubah Proyek</h1>
            <p>Proyek ini sudah dipublikasikan. Perubahan material akan diberitahukan kepada pelamar.</p>
            <div class="row mt8">
                <span class="bd {{ $project->status->badge() }}" dusk="status-proyek">{{ $project->status->label() }}</span>
                <span class="sub" dusk="info-proyek">{{ $kode }} &middot; {{ $project->applications_count }} pelamar</span>
            </div>
        </div>
        <div class="act">
            <a href="{{ route('umkm.proyek.index') }}" class="btn o" dusk="batal-ubah">Batal</a>
            <button type="submit" form="form-proyek" class="btn p" dusk="simpan-perubahan">
                <i data-lucide="save" class="ic" width="16" height="16"></i>Simpan Perubahan
            </button>
        </div>
    </div>

    <form id="form-proyek" method="POST" action="{{ route('umkm.proyek.perbarui.simpan', $project) }}">
        @csrf
        @method('PUT')
        <div class="grid g31">
            <div>@include('umkm.proyek._form', ['kompensasiTerkunci' => true])</div>
            <div>
                <section class="card" dusk="ringkasan-perubahan">
                    <div class="ch"><i data-lucide="git-compare" class="ic" width="20" height="20"></i><h3>Ringkasan Perubahan</h3></div>
                    <p class="sub" id="ringkasan-kosong" dusk="ringkasan-kosong">Belum ada kolom yang diubah.</p>
                    <div id="daftar-perubahan"></div>
                    <div class="al info mt16">
                        <i data-lucide="info" class="ic" width="19" height="19"></i>
                        <div>Riwayat lamaran yang sudah masuk tetap tersimpan dan statusnya tidak berubah.</div>
                    </div>
                    @if ($acceptedCount > 0)
                        <div class="hint mt8">{{ $acceptedCount }} kandidat sudah diterima, jadi kuota minimal {{ $acceptedCount }}.</div>
                    @endif
                </section>

                {{-- [PBI-42] Pelamar yang Diberi Tahu: muncul saat ada perubahan material (mockup 4.5.17, panel kanan bawah) --}}
                <section class="card mt16" dusk="panel-pelamar">
                    <div class="ch"><i data-lucide="bell-ring" class="ic" width="20" height="20"></i><h3>Pelamar yang Diberi Tahu</h3></div>
                    <p class="sub" id="pelamar-tanpa-material" dusk="pelamar-tanpa-material">Belum ada perubahan material. Pelamar tidak akan diberi tahu.</p>

                    @if ($pelamarAktif->isEmpty())
                        <p class="sub" id="pelamar-tanpa-aktif" dusk="pelamar-tanpa-aktif" hidden>Belum ada pelamar aktif, jadi tidak ada notifikasi yang dikirim.</p>
                    @else
                        <div id="pelamar-diberi-tahu" hidden>
                            <p dusk="jumlah-penerima">{{ $pelamarAktif->count() }} pelamar akan diberi tahu setelah perubahan disimpan.</p>
                            <div dusk="daftar-penerima">
                                @foreach ($pelamarAktif as $application)
                                    <div class="between mt8" dusk="penerima-{{ $application->id }}">
                                        <span>{{ $application->candidateProfile?->full_name ?: $application->candidateProfile?->user?->name }}</span>
                                        <span class="bd {{ $application->status->badge() }}">{{ $application->status->label() }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <div class="sub mt12">Pratinjau pesan</div>
                            <div class="al info mt8">
                                <i data-lucide="bell" class="ic" width="19" height="19"></i>
                                <div id="pratinjau-pesan" dusk="pratinjau-pesan"></div>
                            </div>
                        </div>
                    @endif
                </section>
            </div>

                {{-- [PBI-42] Pelamar yang Diberi Tahu: muncul saat ada perubahan material (mockup 4.5.17, panel kanan bawah) --}}
                <section class="card mt16" dusk="panel-pelamar">
                    <div class="ch"><i data-lucide="bell-ring" class="ic" width="20" height="20"></i><h3>Pelamar yang Diberi Tahu</h3></div>
                    <p class="sub" id="pelamar-tanpa-material" dusk="pelamar-tanpa-material">Belum ada perubahan material. Pelamar tidak akan diberi tahu.</p>

                    @if ($pelamarAktif->isEmpty())
                        <p class="sub" id="pelamar-tanpa-aktif" dusk="pelamar-tanpa-aktif" hidden>Belum ada pelamar aktif, jadi tidak ada notifikasi yang dikirim.</p>
                    @else
                        <div id="pelamar-diberi-tahu" hidden>
                            <p dusk="jumlah-penerima">{{ $pelamarAktif->count() }} pelamar akan diberi tahu setelah perubahan disimpan.</p>
                            <div dusk="daftar-penerima">
                                @foreach ($pelamarAktif as $application)
                                    <div class="between mt8" dusk="penerima-{{ $application->id }}">
                                        <span>{{ $application->candidateProfile?->full_name ?: $application->candidateProfile?->user?->name }}</span>
                                        <span class="bd {{ $application->status->badge() }}">{{ $application->status->label() }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <div class="sub mt12">Pratinjau pesan</div>
                            <div class="al info mt8">
                                <i data-lucide="bell" class="ic" width="19" height="19"></i>
                                <div id="pratinjau-pesan" dusk="pratinjau-pesan"></div>
                            </div>
                        </div>
                    @endif
                </section>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('form-proyek');
    if (!form) return;

    const asli = @json($asli);

    // [PBI-42] Nama kolom material di pesan dan nama usaha, sama dengan ProjectService::materialChangeMessage().
    const labelMaterial = @json(\App\Services\ProjectService::MATERIAL_FIELDS);
    const namaUsaha = @json($namaUsaha);

    const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
    const tanggal = v => v ? new Date(v + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '-';
    const skills = () => [...form.querySelectorAll('[name="skills[]"]:checked')];

    // Nilai sekarang (untuk dibandingkan) dan teks yang ditampilkan di Ringkasan Perubahan.
    const sekarang = {
        title: () => [form.title.value.trim(), form.title.value.trim()],
        category_id: () => [form.category_id.value, form.category_id.selectedOptions[0]?.text ?? '-'],
        skills: () => [skills().map(c => c.value).sort((a, b) => a - b).join(','), skills().map(c => c.closest('.pick').innerText.trim()).join(', ')],
        description: () => [form.description.value.trim(), form.description.value.trim()],
        expected_output: () => [form.expected_output.value.trim(), form.expected_output.value.trim()],
        application_deadline: () => [form.application_deadline.value, tanggal(form.application_deadline.value)],
        target_completion_date: () => [form.target_completion_date.value, tanggal(form.target_completion_date.value)],
        quota: () => [form.quota.value, form.quota.value + ' orang'],
    };
    const wadah = key => (key === 'skills' ? form.querySelector('[name="skills[]"]') : form.elements[key])?.closest('.fl');

        // [PBI-42] Isi pesan sama persis dengan notifikasi yang dikirim, dipotong 255 karakter.
    function pesanNotifikasi(kolom) {
        const teks = 'Proyek ' + form.title.value.trim() + ' diperbarui oleh ' + namaUsaha + ': '
            + kolom.map(key => labelMaterial[key]).join(', ') + '. Buka detail proyek untuk melihat perubahan.';
        return Array.from(teks).slice(0, 255).join('');
    }

    // [PBI-42] Panel Pelamar yang Diberi Tahu mengikuti kolom material yang berubah.
    function perbaruiPanelPelamar(berubah) {
        const kolom = Object.keys(labelMaterial).filter(key => berubah.includes(key));
        const adaMaterial = kolom.length > 0;

        document.getElementById('pelamar-tanpa-material').hidden = adaMaterial;

        const tanpaAktif = document.getElementById('pelamar-tanpa-aktif');
        if (tanpaAktif) tanpaAktif.hidden = !adaMaterial;

        const diberiTahu = document.getElementById('pelamar-diberi-tahu');
        if (diberiTahu) {
            diberiTahu.hidden = !adaMaterial;
            document.getElementById('pratinjau-pesan').textContent = adaMaterial ? pesanNotifikasi(kolom) : '';
        }
    }

    function perbarui() {
        const daftar = [];
        const berubahKeys = [];

        Object.keys(asli).forEach(key => {
            const [nilai, tampil] = sekarang[key]();
            const berubah = nilai !== String(asli[key].nilai ?? '').trim();
            const fl = wadah(key);
            if (!fl) return;

            fl.querySelector('[data-diubah]')?.remove();
            fl.querySelector('[data-sebelumnya]')?.remove();

            if (berubah) {
                berubahKeys.push(key);
                fl.querySelector('label').insertAdjacentHTML('beforeend', ` <span class="bd warn" data-diubah dusk="diubah-${key}">Diubah</span>`);
                fl.insertAdjacentHTML('beforeend', `<div class="hint" data-sebelumnya dusk="sebelumnya-${key}">Sebelumnya: ${esc(asli[key].tampil)}</div>`);
                daftar.push(`<div class="mt12" dusk="perubahan-${key}">
                    <div class="between"><b>${esc(asli[key].label)}</b>${asli[key].material ? '<span class="bd warn">Material</span>' : ''}</div>
                    <div class="sub"><s>${esc(asli[key].tampil)}</s></div>
                    <div>&rarr; ${esc(tampil)}</div></div>`);
            }
        });

        document.getElementById('daftar-perubahan').innerHTML = daftar.join('');
        document.getElementById('ringkasan-kosong').hidden = daftar.length > 0;
        perbaruiPanelPelamar(berubahKeys);
    }

    form.addEventListener('input', perbarui);
    form.addEventListener('change', perbarui);
    perbarui();
})();
</script>
@endpush
