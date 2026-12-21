<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class RatingSummaryController extends Controller
{
    public function candidateIndex(Request $request): View
    {
        $userId = (int) $request->user()->id;
        $data = $this->buildCandidateSummary($userId);

        return view('penilaian.rata-rata', [
            'role' => 'kandidat',
            'stats' => $data['stats'],
            'histories' => $data['histories'],
            'givenEvaluations' => $data['givenEvaluations'],
            'receivedEvaluations' => collect(),
            'breakdown' => $data['breakdown'],
        ]);
    }

    public function umkmIndex(Request $request): View
    {
        $userId = (int) $request->user()->id;
        $data = $this->buildUmkmSummary($userId);

        return view('penilaian.rata-rata', [
            'role' => 'umkm',
            'stats' => $data['stats'],
            'histories' => collect(),
            'givenEvaluations' => collect(),
            'receivedEvaluations' => $data['receivedEvaluations'],
            'breakdown' => $data['breakdown'],
        ]);
    }

    private function buildCandidateSummary(int $userId): array
    {
        $evaluations = $this->safeLoadEvaluations();

        $received = $evaluations->filter(function ($eval) use ($userId) {
            $reviewerId = (int) (data_get($eval, 'reviewer_id') ?? 0);
            if ($reviewerId === $userId) {
                return false;
            }

            $candidateUserId = data_get($eval, 'agreement.application.candidateProfile.user_id')
                ?? data_get($eval, 'agreement.candidateProfile.user_id')
                ?? data_get($eval, 'candidateProfile.user_id')
                ?? data_get($eval, 'reviewee_id')
                ?? data_get($eval, 'evaluated_user_id')
                ?? data_get($eval, 'target_user_id');

            return (int) $candidateUserId === $userId;
        })->values();

        $given = $evaluations->filter(function ($eval) use ($userId) {
            return (int) data_get($eval, 'reviewer_id') === $userId;
        })->values();

        $histories = $received->map(fn ($eval) => $this->mapEvaluationItem($eval, 'umkm', 'Selesai'));
        $givenMapped = $given->map(fn ($eval) => $this->mapEvaluationItem($eval, 'umkm', 'Terkirim'));

        $ratings = $received->pluck('rating')
            ->map(fn ($r) => $r !== null ? (float) $r : null)
            ->filter(fn ($r) => $r !== null);

        $count = $received->count();
        $avg = $ratings->isNotEmpty() ? round($ratings->avg(), 1) : null;
        $latest = $histories->first();

        return [
            'stats' => [
                'has_ratings' => $count > 0 && $avg !== null,
                'average_rating' => $avg ?? 0.0,
                'average_rating_formatted' => $avg !== null ? number_format($avg, 1, ',', '.') : null,
                'total_count' => $count,
                'given_count' => $givenMapped->count(),
                'latest_period' => $latest['period'] ?? '-',
                'latest_title' => $latest['title'] ?? 'Belum ada proyek selesai',
            ],
            'histories' => $histories,
            'givenEvaluations' => $givenMapped,
            'breakdown' => $this->buildBreakdown($received),
        ];
    }

    private function buildUmkmSummary(int $userId): array
    {
        $evaluations = $this->safeLoadEvaluations();

        $received = $evaluations->filter(function ($eval) use ($userId) {
            $reviewerId = (int) (data_get($eval, 'reviewer_id') ?? 0);
            if ($reviewerId === $userId) {
                return false;
            }

            $umkmUserId = data_get($eval, 'agreement.application.project.umkmProfile.user_id')
                ?? data_get($eval, 'agreement.project.umkmProfile.user_id')
                ?? data_get($eval, 'umkmProfile.user_id')
                ?? data_get($eval, 'reviewee_id')
                ?? data_get($eval, 'evaluated_user_id')
                ?? data_get($eval, 'target_user_id');

            return (int) $umkmUserId === $userId;
        })->values();

        $mapped = $received->map(fn ($eval) => $this->mapEvaluationItem($eval, 'candidate', 'Selesai'));

        $ratings = $received->pluck('rating')
            ->map(fn ($r) => $r !== null ? (float) $r : null)
            ->filter(fn ($r) => $r !== null);

        $count = $received->count();
        $avg = $ratings->isNotEmpty() ? round($ratings->avg(), 1) : null;
        $latest = $mapped->first();

        return [
            'stats' => [
                'has_ratings' => $count > 0 && $avg !== null,
                'average_rating' => $avg ?? 0.0,
                'average_rating_formatted' => $avg !== null ? number_format($avg, 1, ',', '.') : null,
                'total_count' => $count,
                'latest_period' => $latest['period'] ?? '-',
                'latest_title' => $latest['title'] ?? 'Belum ada evaluasi diterima',
            ],
            'receivedEvaluations' => $mapped,
            'breakdown' => $this->buildBreakdown($received),
        ];
    }

    private function mapEvaluationItem($eval, string $counterpartType, string $status): array
    {
        $projectTitle = data_get($eval, 'agreement.application.project.title')
            ?? data_get($eval, 'agreement.project.title')
            ?? data_get($eval, 'project.title')
            ?? 'Kesepakatan Proyek';

        $createdAt = data_get($eval, 'created_at');
        $dateLabel = $createdAt ? optional($createdAt)->locale('id')->translatedFormat('d M Y') : '-';

        $ratingValue = data_get($eval, 'rating')
            ?? data_get($eval, 'score')
            ?? 0;

        $commentValue = data_get($eval, 'comment')
            ?? data_get($eval, 'review')
            ?? data_get($eval, 'notes');

        $item = [
            'title' => $projectTitle,
            'period' => $dateLabel ?: '-',
            'status' => $status,
            'rating' => (int) $ratingValue,
            'comment' => $commentValue,
        ];

        if ($counterpartType === 'candidate') {
            $item['candidate_name'] = data_get($eval, 'agreement.application.candidateProfile.full_name')
                ?? data_get($eval, 'agreement.application.candidateProfile.user.name')
                ?? data_get($eval, 'reviewer.name')
                ?? 'Kandidat';
        } else {
            $item['umkm_name'] = data_get($eval, 'agreement.application.project.umkmProfile.business_name')
                ?? data_get($eval, 'agreement.project.umkmProfile.business_name')
                ?? data_get($eval, 'agreement.umkm_name')
                ?? 'UMKM Mitra';
        }

        return $item;
    }

    private function buildBreakdown(Collection $evaluations): array
    {
        $total = max(1, $evaluations->count());
        $result = [];

        for ($star = 5; $star >= 1; $star--) {
            $count = $evaluations->filter(function ($e) use ($star) {
                $val = data_get($e, 'rating') ?? data_get($e, 'score') ?? 0;
                return (int) $val === $star;
            })->count();

            $result[$star] = [
                'count' => $count,
                'percent' => $evaluations->isEmpty() ? 0 : (int) round(($count / $total) * 100),
            ];
        }

        return $result;
    }

    private function safeLoadEvaluations(): Collection
    {
        if (! class_exists(Evaluation::class) || ! Schema::hasTable('evaluations')) {
            return collect();
        }

        $query = Evaluation::query();
        $relations = [
            'reviewer',
            'agreement.application.project.umkmProfile',
            'agreement.application.candidateProfile.user',
        ];

        $availableRelations = array_filter($relations, function ($rel) {
            $root = explode('.', $rel)[0];
            return method_exists(Evaluation::class, $root);
        });

        if (! empty($availableRelations)) {
            $query->with($availableRelations);
        }

        if (Schema::hasColumn('evaluations', 'created_at')) {
            $query->latest();
        }

        return $query->get();
    }
}