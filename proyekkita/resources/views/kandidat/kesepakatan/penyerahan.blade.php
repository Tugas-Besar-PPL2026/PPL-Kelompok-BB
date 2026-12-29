{{--
    [PBI-31 / FR-14] Halaman Penyerahan Hasil Pekerjaan (Kandidat).
    Variabel (SubmissionService::page): $agreement, $project, $code, $umkmName, $candidateName,
    $deadline, $deadlinePassed, $stages, $form, $revision, $history.

    Bagian halaman:
      - _ringkasan-kesepakatan : kode, status, judul proyek, UMKM, tenggat, linimasa 5 tahap
      - _catatan-revisi        : banner permintaan revisi UMKM (PBI-33)
      - _form-penyerahan       : form Kirim Hasil Pekerjaan (Versi 1, PBI-31) / Kirim Versi Perbaikan (Versi n+1, PBI-33),
                                 atau kartu info bila tidak dapat mengirim
      - _riwayat-versi         : Riwayat Versi (baca saja)
--}}
@extends('layouts.app')
@section('title', 'Penyerahan Hasil Pekerjaan')

@push('styles')
@include('kesepakatan._gaya')
@endpush

@section('content')
    <div class="ps-page" dusk="halaman-penyerahan">
        <nav class="crumb" aria-label="Lokasi halaman">
            <a href="{{ route('kandidat.kesepakatan.index') }}">Kesepakatan &amp; Progres</a>
            <i data-lucide="chevron-right" class="ic" width="13" height="13"></i>
            @if ($agreement->status === \App\Enums\AgreementStatus::Draft)
                <span>{{ \App\Support\AgreementPresenter::code($agreement) }}</span>
            @else
                <a dusk="kembali-kesepakatan" href="{{ route('kandidat.kesepakatan.show', $agreement) }}#detail-kesepakatan">{{ \App\Support\AgreementPresenter::code($agreement) }}</a>
            @endif
            <i data-lucide="chevron-right" class="ic" width="13" height="13"></i>
            <span>Penyerahan Hasil</span>
        </nav>
        <div class="ph">
            <div>
                <h1>Penyerahan Hasil Pekerjaan</h1>
                <p>{{ $form['canSubmit'] ? ($revision ? 'Baca catatan UMKM, lalu kirim perbaikan sebagai versi baru.' : 'Kirim hasil pekerjaan agar UMKM dapat meninjaunya.') : 'Lihat status, berkas, dan catatan UMKM pada riwayat versi.' }}</p>
            </div>
        </div>

        @include('kandidat.kesepakatan._ringkasan-kesepakatan')

        @if ($revision)
            @include('kandidat.kesepakatan._catatan-revisi')
        @endif

        <div class="grid g21 ps-grid">
            <div>@include('kandidat.kesepakatan._form-penyerahan')</div>
            <div>@include('kandidat.kesepakatan._riwayat-versi')</div>
        </div>
    </div>
@endsection
