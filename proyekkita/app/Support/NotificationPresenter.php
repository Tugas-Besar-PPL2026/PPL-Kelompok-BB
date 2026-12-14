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
    // Satu definisi per kategori, dipakai ulang oleh beberapa kata kunci di CATEGORIES (hindari literal duplikat).
    // Pembatalan kesepakatan (PBI-27/28) termasuk jenis "Kesepakatan", dengan ikon tersendiri.
    private const CAT_CANCELLATION = ['Kesepakatan', 'circle-x', 'bad'];
    private const CAT_VERIFICATION = ['Verifikasi', 'badge-check', 'pur'];
    private const CAT_PAYMENT = ['Pembayaran', 'wallet', 'ok'];
    private const CAT_PROGRESS = ['Progres', 'trending-up', 'info'];
    private const CAT_SUBMISSION = ['Hasil Pekerjaan', 'upload', 'info'];
    private const CAT_EVALUATION = ['Evaluasi', 'star', 'warn'];
    private const CAT_AGREEMENT = ['Kesepakatan', 'handshake', 'info'];
    private const CAT_APPLICATION = ['Lamaran', 'send', 'info'];
    private const CAT_PROJECT = ['Proyek', 'briefcase', 'grey'];

    public const CATEGORIES = [
        'cancellation' => self::CAT_CANCELLATION,
        'pembatalan' => self::CAT_CANCELLATION,
        'verification' => self::CAT_VERIFICATION,
        'umkm_profile' => self::CAT_VERIFICATION,
        'payment' => self::CAT_PAYMENT,
        'pembayaran' => self::CAT_PAYMENT,
        'progress' => self::CAT_PROGRESS,
        'progres' => self::CAT_PROGRESS,
        'submission' => self::CAT_SUBMISSION,
        'penyerahan' => self::CAT_SUBMISSION,
        'revision' => self::CAT_SUBMISSION,
        'evaluat' => self::CAT_EVALUATION,
        'agreement' => self::CAT_AGREEMENT,
        'kesepakatan' => self::CAT_AGREEMENT,
        'application' => self::CAT_APPLICATION,
        'lamaran' => self::CAT_APPLICATION,
        'proyek' => self::CAT_PROJECT,
        'project' => self::CAT_PROJECT,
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
