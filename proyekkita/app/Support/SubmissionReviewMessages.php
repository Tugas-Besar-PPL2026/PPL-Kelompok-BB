<?php

namespace App\Support;
use App\Support\SubmissionReviewMessages;

class SubmissionReviewMessages
{
    public const MSG_APPROVED = 'Hasil pekerjaan Versi :version disetujui.';
    public const MSG_REVISION = 'Permintaan revisi untuk Versi :version berhasil dikirim kepada kandidat.';
    public const MSG_AGREEMENT_INACTIVE = 'Kesepakatan berstatus :status. Hasil pekerjaan hanya dapat ditinjau pada kesepakatan Aktif.';
    public const MSG_NO_SUBMISSION = 'Kandidat belum menyerahkan hasil pekerjaan.';
    public const MSG_ALREADY_APPROVED = 'Hasil pekerjaan Versi :version sudah disetujui.';
    public const MSG_WAITING_REVISION = 'Versi :version sedang diperbaiki kandidat. Tunggu versi perbaikan untuk ditinjau.';
    public const MSG_STALE = 'Versi yang ditinjau sudah berubah. Muat ulang halaman lalu tinjau versi terbaru.';
    public const MSG_LIMIT_REACHED = 'Batas revisi sudah habis (:used dari :limit). Hasil pekerjaan hanya dapat disetujui.';
}