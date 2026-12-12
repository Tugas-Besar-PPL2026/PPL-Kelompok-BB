<?php

namespace App\Support;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * [PBI-41] Fungsi bantu tampilan untuk halaman Notifikasi: kategori, ikon, warna, waktu, dan tautan
 * "Lihat aktivitas" menuju halaman terkait sesuai peran pengguna.
 *
 * Notifikasi dibuat oleh banyak PBI dengan nilai `type` dan `related_type` yang berbeda-beda
 * (mis. 'agreement', 'umkm_profile', atau nama kelas 'App\Models\Project'). Semuanya dinormalkan di sini,
 * jadi PBI baru cukup menambah satu baris pada CATEGORIES / LINKS bila perlu.
 */
class NotificationPresenter
{
    /**
     * Kata kunci (dicari pada type + related_type) => [label kategori, ikon Lucide, kelas badge].
     * Urutan penting: yang lebih spesifik ditaruh di atas.
     */
    private const CATEGORIES = [
        'cancellation' => ['Pembatalan', 'circle-x', 'bad'],
        'pembatalan' => ['Pembatalan', 'circle-x', 'bad'],
        'verification' => ['Verifikasi', 'badge-check', 'pur'],
        'umkm_profile' => ['Verifikasi', 'badge-check', 'pur'],
        'payment' => ['Pembayaran', 'wallet', 'ok'],
        'pembayaran' => ['Pembayaran', 'wallet', 'ok'],
        'progress' => ['Progres', 'trending-up', 'info'],
        'progres' => ['Progres', 'trending-up', 'info'],
        'submission' => ['Hasil Pekerjaan', 'upload', 'info'],
        'penyerahan' => ['Hasil Pekerjaan', 'upload', 'info'],
        'revision' => ['Hasil Pekerjaan', 'upload', 'info'],
        'evaluat' => ['Evaluasi', 'star', 'warn'],
        'agreement' => ['Kesepakatan', 'handshake', 'info'],
        'kesepakatan' => ['Kesepakatan', 'handshake', 'info'],
        'application' => ['Lamaran', 'send', 'info'],
        'lamaran' => ['Lamaran', 'send', 'info'],
        'proyek' => ['Proyek', 'briefcase', 'grey'],
        'project' => ['Proyek', 'briefcase', 'grey'],
    ];

    private const DEFAULT_CATEGORY = ['Umum', 'bell', 'grey'];

    /**
     * related_type (dinormalkan) => peran => [nama route, apakah route butuh related_id].
     * Peran yang tidak tercantum tidak mendapat tautan.
     */
    private const LINKS = [
        'agreement' => [
            'umkm' => ['umkm.kesepakatan.show', true],
            'kandidat' => ['kandidat.kesepakatan.show', true],
        ],
        'project' => [
            'umkm' => ['umkm.proyek.index', false],
            'kandidat' => ['kandidat.proyek.show', true],
            'admin' => ['admin.moderasi.index', false],
        ],
        'umkm_profile' => [
            'umkm' => ['umkm.profil.edit', false],
            'admin' => ['admin.verifikasi.show', true],
        ],
        'application' => [
            'umkm' => ['umkm.seleksi.show', true],
            'kandidat' => ['kandidat.lamaran.index', false],
        ],
    ];

    /** @return array{label: string, icon: string, badge: string} */
    public static function category(Notification $notification): array
    {
        $haystack = Str::lower($notification->type.' '.self::relatedKey($notification->related_type));

        foreach (self::CATEGORIES as $keyword => [$label, $icon, $badge]) {
            if (str_contains($haystack, $keyword)) {
                return compact('label', 'icon', 'badge');
            }
        }

        [$label, $icon, $badge] = self::DEFAULT_CATEGORY;

        return compact('label', 'icon', 'badge');
    }

    /** URL halaman aktivitas terkait untuk pengguna ini, atau null bila tidak ada. */
    public static function link(Notification $notification, User $user): ?string
    {
        $key = self::relatedKey($notification->related_type);
        $target = self::LINKS[$key][$user->role->value] ?? null;

        if ($target === null) {
            return null;
        }

        [$routeName, $needsId] = $target;

        if (! Route::has($routeName) || ($needsId && $notification->related_id === null)) {
            return null;
        }

        return $needsId ? route($routeName, $notification->related_id) : route($routeName);
    }

    /** Contoh: "5 menit yang lalu". */
    public static function relativeTime(Notification $notification): string
    {
        return $notification->created_at
            ? $notification->created_at->copy()->locale('id')->diffForHumans()
            : '-';
    }

    /** 'App\Models\UmkmProfile' -> 'umkm_profile', 'agreement' -> 'agreement'. */
    public static function relatedKey(?string $relatedType): string
    {
        return $relatedType ? Str::snake(class_basename($relatedType)) : '';
    }
}
