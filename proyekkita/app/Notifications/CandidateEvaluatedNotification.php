<?php

namespace App\Notifications;

use App\Models\Evaluation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CandidateEvaluatedNotification extends Notification
{
    use Queueable;

    public function __construct(public Evaluation $evaluation)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Evaluasi Kinerja Baru',
            'message' => 'UMKM telah memberikan rating ' . $this->evaluation->rating . '/5 untuk kesepakatan #' . $this->evaluation->agreement_id,
            'evaluation_id' => $this->evaluation->id,
            'agreement_id' => $this->evaluation->agreement_id,
            'rating' => $this->evaluation->rating,
        ];
    }
}