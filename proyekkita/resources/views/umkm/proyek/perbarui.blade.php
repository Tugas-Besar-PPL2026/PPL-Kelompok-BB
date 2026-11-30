{{-- [PBI-22 / FR-06] Ubah Proyek yang sudah dipublikasikan, mockup 4.5.17 (tanpa panel Pelamar yang Diberi Tahu, PBI-42). --}}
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
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('form-proyek');
    if (!form) return;

    const asli = @json($asli);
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

    function perbarui() {
        const daftar = [];

        Object.keys(asli).forEach(key => {
            const [nilai, tampil] = sekarang[key]();
            const berubah = nilai !== String(asli[key].nilai ?? '').trim();
            const fl = wadah(key);
            if (!fl) return;

            fl.querySelector('[data-diubah]')?.remove();
            fl.querySelector('[data-sebelumnya]')?.remove();

            if (berubah) {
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
    }

    form.addEventListener('input', perbarui);
    form.addEventListener('change', perbarui);
    perbarui();
})();
</script>
@endpush
