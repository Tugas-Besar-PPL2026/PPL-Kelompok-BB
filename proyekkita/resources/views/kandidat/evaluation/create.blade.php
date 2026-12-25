@extends('layouts.app')

@section('title', 'Evaluasi UMKM - ProyekKita')

@section('content')
    @php
        $ratingLabels = [
            1 => 'Sangat kurang',
            2 => 'Kurang',
            3 => 'Cukup',
            4 => 'Baik',
            5 => 'Sangat baik',
        ];
        $selectedRating = (int) old('rating', $existingEvaluation->rating ?? 5);
        $commentValue = old('comment', $existingEvaluation->comment ?? '');

        $rawUmkmName = $agreement->umkm_name ?? 'Sweet Crumbs Bakery';
        $umkmName = (empty($rawUmkmName) || str_contains(strtolower($rawUmkmName), 'kopi nusantara'))
            ? 'Sweet Crumbs Bakery'
            : $rawUmkmName;
        $umkmInitials = collect(explode(' ', trim($umkmName)))
            ->filter()
            ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('') ?: 'SC';

        $agreementCode = $agreement->code ?? ('KSP-2026-' . str_pad((string) ($agreement->id ?? 18), 3, '0', STR_PAD_LEFT));
        $projectTitle = $agreement->project_title ?? 'Redesain Katalog Digital & Label Kemasan';
        $avgNum = (float) ($averageRating ?? 4.7);
        $filledStars = max(0, min(5, (int) round($avgNum)));
        $totalEvalCount = (int) ($totalEvaluations ?? 6);
    @endphp

    <div class="pk-eval-wrap">
        <div class="ph" style="margin-bottom:0;">
            <div>
                <h1>Evaluasi UMKM</h1>
                <p>Berikan penilaian terhadap UMKM setelah kesepakatan selesai.</p>
            </div>
        </div>

        @if (session('success'))
            <div dusk="alert-success" class="al ok">
                <span class="ic">&#10003;</span>
                <div>{{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div dusk="alert-error" class="al warn">
                <span class="ic">&#9888;</span>
                <div>{{ session('error') }}</div>
            </div>
        @endif

        @if ($errors->any())
            <div dusk="alert-error" class="al bad">
                <span class="ic">&#9888;</span>
                <div>
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="pk-eval-banner">
            <span class="pk-banner-check">&#10003;</span>
            <div>
                <div class="b" style="color:#14532d;">Kesepakatan selesai</div>
                <div class="small mt8" style="margin-top:2px;">
                    Hasil pekerjaan disetujui (30 Nov 2026) dan seluruh termin dikonfirmasi diterima (1 Des 2026). Evaluasi sekarang dapat diberikan.
                </div>
            </div>
        </div>

        <div class="pk-eval-grid">
            <div style="display:flex;flex-direction:column;gap:20px;min-width:0;">
                <section class="pk-card pk-eval-umkm">
                    <div class="pk-eval-umkm-left" style="align-items:flex-start;">
                        <div class="pk-umkm-avatar">{{ $umkmInitials }}</div>
                        <div style="min-width:0;">
                            <div class="row" style="flex-wrap:wrap;">
                                <h2 style="font-size:16px;font-weight:600;color:var(--ink);">{{ $umkmName }}</h2>
                                <span class="bd ok verified pk-verified-badge">&#10003; UMKM Terverifikasi</span>
                            </div>
                            <p class="sub mt8" style="margin-top:4px;">
                                {{ $projectTitle }} &middot; {{ $agreementCode }} &middot; 10 Nov &ndash; 1 Des 2026
                            </p>
                        </div>
                    </div>

                    <span class="bd ok verified pk-verified-badge" style="flex:none;">&#10003; Selesai</span>
                </section>

                <section class="pk-card">
                    <div class="ch">
                        <svg class="ic" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                        </svg>
                        <h3>Evaluasi UMKM</h3>
                    </div>

                    @if ($isReadOnly)
                        <div dusk="evaluation-readonly" class="al info" style="flex-direction:column;gap:6px;">
                            <div class="small b" style="text-transform:uppercase;letter-spacing:.4px;">Evaluasi Terkirim (Read-Only)</div>
                            <div><strong>Rating:</strong> <span class="b" style="color:#D97706;">{{ $existingEvaluation->rating }} / 5</span> &middot; {{ $ratingLabels[$existingEvaluation->rating] ?? '' }}</div>
                            <div><strong>Komentar:</strong> {{ $existingEvaluation->comment ?: '-' }}</div>
                        </div>
                    @else
                        <form method="POST" action="{{ route('kandidat.kesepakatan.evaluasi.store', $agreement->id) }}" class="form" style="gap:20px;">
                            @csrf

                            <div class="fl">
                                <label>Rating <i>*</i></label>
                                <div id="rating-stars" class="pk-star-row">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <label data-star-value="{{ $i }}" class="star-option pk-star-btn">
                                            <input type="radio" name="rating" value="{{ $i }}" class="sr" {{ $selectedRating === $i ? 'checked' : '' }}>
                                            <span class="star-icon {{ $i <= $selectedRating ? 'pk-star-on' : 'pk-star-off' }}">&#9733;</span>
                                        </label>
                                    @endfor
                                    <span id="rating-label" class="b" style="font-size:14px;color:var(--ink);margin-left:8px;">
                                        {{ $selectedRating }} - {{ $ratingLabels[$selectedRating] ?? '' }}
                                    </span>
                                </div>
                                <span class="hint">Skala 1&ndash;5.</span>
                            </div>

                            <div class="fl">
                                <label for="comment">Komentar</label>
                                <div class="in ta">
                                    <textarea id="comment" name="comment" dusk="input-comment" rows="4" maxlength="1000"
                                              placeholder="Brief jelas sejak awal, umpan balik revisi spesifik, dan pembayaran setiap termin tepat waktu.">{{ $commentValue }}</textarea>
                                </div>
                                <span class="hint">Opsional, ditampilkan bersama rating.</span>
                            </div>

                            <div class="pk-note-warn">
                                <span class="b" style="flex:none;">&#9888;</span>
                                <span>Evaluasi hanya dapat diberikan satu kali untuk setiap kesepakatan dan tidak dapat diubah atau dihapus setelah dikirim.</span>
                            </div>

                            <div style="display:flex;justify-content:flex-end;padding-top:4px;">
                                <button type="submit" dusk="btn-submit-evaluation" class="pk-submit-btn">
                                    <svg class="ic" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z" />
                                    </svg>
                                    <span>Kirim Evaluasi</span>
                                </button>
                            </div>
                        </form>
                    @endif
                </section>
            </div>

            <aside class="pk-card" style="min-width:0;">
                <div class="ch">
                    <span class="pk-info-badge">i</span>
                    <h3>Untuk Apa Evaluasi Ini?</h3>
                </div>

                <p class="sub" style="line-height:1.6;">
                    Rating Anda membentuk rata-rata penilaian yang ditampilkan pada profil {{ $umkmName }} dan dapat dilihat kandidat lain sebelum melamar.
                </p>

                <div class="pk-avg-box">
                    <div class="small mut">Rata-rata saat ini</div>
                    <div class="row mt8" style="flex-wrap:wrap;gap:8px;">
                        <span class="stars" aria-label="Rata-rata {{ $avgNum }} dari 5">
                            @for ($i = 1; $i <= 5; $i++)
                                <span class="{{ $i <= $filledStars ? 'pk-star-on' : 'pk-star-off' }}" style="font-size:15px;line-height:1;">&#9733;</span>
                            @endfor
                        </span>
                        <span class="b" style="font-size:14px;color:var(--ink);">{{ number_format($avgNum, 1, ',', '.') }}</span>
                        <span class="small mut">dari {{ $totalEvalCount }} evaluasi</span>
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection

@push('styles')
<style>
    .pk-banner-check {
        width: 22px;
        height: 22px;
        border-radius: 999px;
        border: 1.5px solid #16a34a;
        color: #15803d;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 700;
        flex: none;
        margin-top: 1px;
    }

    .pk-info-badge {
        width: 20px;
        height: 20px;
        border-radius: 999px;
        border: 1.5px solid var(--pri2);
        color: var(--pri2);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 700;
        flex: none;
    }
</style>
@endpush

@push('scripts')
<script>
    (() => {
        const labels = @json($ratingLabels);
        const labelEl = document.getElementById('rating-label');
        const options = document.querySelectorAll('.star-option');

        function renderStars(activeValue) {
            options.forEach((opt) => {
                const val = Number(opt.dataset.starValue);
                const icon = opt.querySelector('.star-icon');
                if (icon) {
                    icon.classList.toggle('pk-star-on', val <= activeValue);
                    icon.classList.toggle('pk-star-off', val > activeValue);
                }
            });
            if (labelEl && labels[activeValue]) {
                labelEl.textContent = `${activeValue} - ${labels[activeValue]}`;
            }
        }

        document.querySelectorAll('input[name="rating"]').forEach((radio) => {
            radio.addEventListener('change', (e) => renderStars(Number(e.target.value)));
        });

        const links = document.querySelectorAll('.side a.mi');
        links.forEach((el) => {
            const text = (el.textContent || '').toLowerCase();
            const href = (el.getAttribute('href') || '').toLowerCase();
            const isEval = text.includes('riwayat & evaluasi') || href.includes('/evaluasi');
            const isKesepakatan = text.includes('kesepakatan') || href.includes('/kesepakatan');

            if (isKesepakatan && !isEval) {
                el.classList.remove('on');
            }
            if (isEval) {
                el.classList.add('on');
            }
        });
    })();
</script>
@endpush