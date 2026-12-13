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
    public const CATEGORIES = [
        // Pembatalan kesepakatan (PBI-27/28) termasuk jenis "Kesepakatan", dengan ikon tersendiri.
        'cancellation' => ['Kesepakatan', 'circle-x', 'bad'],
        'pembatalan' => ['Kesepakatan', 'circle-x', 'bad'],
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
     * Pilihan filter "Jenis Aktivitas": slug => label, diturunkan dari CATEGORIES (urutan tampil tetap).
     *
     * @return array<string, string>
     */
    public static function types(): array
    {
        $types = [];
        foreach (self::CATEGORIES as [$label]) {
            $types[Str::slug($label)] = $label;
        }

        return $types;
    }

    /**
     * Aturan pencocokan jenis $slug untuk filter di database, sama persis dengan category():
     * notifikasi termasuk jenis ini bila cocok dengan salah satu kata kuncinya DAN tidak cocok dengan kata kunci
     * jenis lain yang letaknya lebih dulu di CATEGORIES (yang lebih dulu cocok yang menentukan label).
     *
     * @return list<array{keyword: string, exclude: list<string>}>
     */
    public static function rulesFor(string $slug): array
    {
        $rules = [];
        $earlierOthers = [];
        foreach (self::CATEGORIES as $keyword => [$label]) {
            if (Str::slug($label) === $slug) {
                $rules[] = ['keyword' => $keyword, 'exclude' => $earlierOthers];
            } else {
                $earlierOthers[] = $keyword;
            }
        }

        return $rules;
    }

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

    /**
     * URL bawaan halaman aktivitas terkait untuk pengguna ini, atau null bila jenis notifikasi tidak punya tujuan.
     * Dipakai untuk menampilkan tombol "Lihat aktivitas"; tujuan akhir (termasuk pengecekan data masih ada)
     * ditentukan NotificationService::targetUrl().
     */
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
