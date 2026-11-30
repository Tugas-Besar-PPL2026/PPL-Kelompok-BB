@extends('layouts.app')

@section('content')
<div class="container py-4 max-w-2xl mx-auto">
    <h1 class="text-2xl font-bold mb-4">Evaluasi Kandidat</h1>

    @if (session('success'))
        <div dusk="alert-success" class="p-3 mb-4 rounded bg-green-100 text-green-800 border border-green-300">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div dusk="alert-error" class="p-3 mb-4 rounded bg-red-100 text-red-800 border border-red-300">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="p-4 mb-4 rounded border bg-gray-50">
        <p><strong>Kandidat:</strong> {{ $candidate->name ?? '-' }}</p>
        <p><strong>Status Kesepakatan:</strong> {{ $agreement->status }}</p>
    </div>

    @if ($existingEvaluation)
        <div dusk="evaluation-readonly" class="p-4 rounded border bg-blue-50 border-blue-200">
            <p class="font-semibold text-blue-900 mb-2">Evaluasi Sudah Terkirim (Read-Only)</p>
            <p class="mb-1"><strong>Rating:</strong> <span dusk="readonly-rating">{{ $existingEvaluation->rating }} / 5</span></p>
            <p><strong>Komentar:</strong> <span dusk="readonly-comment">{{ $existingEvaluation->comment }}</span></p>
        </div>
    @elseif (! $isCompleted)
        <div dusk="evaluation-locked-status" class="p-4 rounded border bg-yellow-50 border-yellow-300 text-yellow-900">
            Evaluasi hanya dapat dilakukan setelah kesepakatan berstatus <strong>Selesai</strong>.
        </div>
    @else
        <form method="POST" action="{{ route('umkm.evaluations.store', $agreement) }}" class="space-y-4">
            @csrf

            <div>
                <label for="rating" class="block font-medium mb-1">Rating Kandidat (1–5)</label>
                <select id="rating" name="rating" dusk="input-rating" class="w-full border rounded p-2">
                    <option value="">-- Pilih Rating --</option>
                    @for ($i = 1; $i <= 5; $i++)
                        <option value="{{ $i }}" @selected(old('rating') == $i)>{{ $i }} Bintang</option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="comment" class="block font-medium mb-1">Komentar Evaluasi</label>
                <textarea id="comment" name="comment" dusk="input-comment" rows="4"
                          class="w-full border rounded p-2"
                          placeholder="Tuliskan penilaian kinerja kandidat...">{{ old('comment') }}</textarea>
            </div>

            <button type="submit" dusk="btn-submit-evaluation"
                    class="px-4 py-2 bg-green-700 text-white rounded hover:bg-green-800">
                Kirim Evaluasi
            </button>
        </form>
    @endif
</div>
@endsection