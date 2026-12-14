<?php

namespace App\Services;

use App\Models\Evaluation;

class RatingSummaryService
{
    /**
     * Ringkasan penilaian berdasarkan reviewee_id.
     *
     * @return array{
     *     count: int,
     *     average_raw: ?float,
     *     average_formatted: ?string,
     *     label: string,
     *     summary_text: string
     * }
     */
    public function forReviewee(?int $userId): array
    {
        if (! $userId) {
            return [
                'count' => 0,
                'average_raw' => null,
                'average_formatted' => null,
                'label' => 'Belum ada penilaian',
                'summary_text' => 'Belum ada penilaian',
            ];
        }

        $stats = Evaluation::query()
            ->where('reviewee_id', $userId)
            ->selectRaw('COUNT(*) as total_count, AVG(rating) as avg_rating')
            ->first();

        $count = (int) ($stats?->total_count ?? 0);

        if ($count === 0 || $stats?->avg_rating === null) {
            return [
                'count' => 0,
                'average_raw' => null,
                'average_formatted' => null,
                'label' => 'Belum ada penilaian',
                'summary_text' => 'Belum ada penilaian',
            ];
        }

        $rounded = round((float) $stats->avg_rating, 1);
        $formatted = number_format($rounded, 1, ',', '');

        return [
            'count' => $count,
            'average_raw' => $rounded,
            'average_formatted' => $formatted,
            'label' => "{$formatted} ({$count} evaluasi)",
            'summary_text' => "{$count} evaluasi",
        ];
    }
}