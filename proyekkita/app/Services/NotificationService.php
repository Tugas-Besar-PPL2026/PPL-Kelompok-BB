<?php

namespace App\Services;

use App\Models\Agreement;
use App\Models\Application;
use App\Models\Notification;
use App\Models\Project;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Support\NotificationPresenter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * [PBI-41] Melihat dan mengelola notifikasi aktivitas (Admin, UMKM, Kandidat).
 *
 *   - Setiap pengguna hanya melihat notifikasinya sendiri, terbaru di atas.
 *   - Filter: semua | belum dibaca | sudah dibaca.
 *   - Membuka notifikasi otomatis menandainya sudah dibaca.
 *   - Pengguna dapat menandai satu / semua notifikasi sudah dibaca, menghapus satu notifikasi,
 *     dan menghapus semua notifikasi yang sudah dibaca.
 *
 * Notifikasi milik pengguna lain diperlakukan seperti tidak ada (404), supaya keberadaannya tidak bocor.
 * Semua perubahan berupa satu query UPDATE/DELETE yang dibatasi user_id, sehingga aman dari klik ganda.
 */
class NotificationService
{
    /** [TC-PBI41-001] 20 notifikasi per halaman. */
    public const PER_PAGE = 20;

    /** Panjang maksimal kolom notifications.message. */
    public const MAX_MESSAGE = 255;

    public const EMPTY_MESSAGE = 'Belum ada notifikasi.';

    public const EMPTY_FILTER_MESSAGE = 'Tidak ada notifikasi untuk filter ini.';

    /** Nilai query string ?status= yang dikenali. */
    public const FILTER_ALL = 'semua';

    public const FILTER_UNREAD = 'belum-dibaca';

    public const FILTER_READ = 'sudah-dibaca';

    public const MARKED_READ_MESSAGE = 'Notifikasi ditandai sudah dibaca.';

    public const ALL_MARKED_READ_MESSAGE = 'Semua notifikasi ditandai sudah dibaca.';

    public const NOTHING_UNREAD_MESSAGE = 'Tidak ada notifikasi yang belum dibaca.';

    public const DELETED_MESSAGE = 'Notifikasi berhasil dihapus.';

    public const READ_DELETED_MESSAGE = 'Notifikasi yang sudah dibaca berhasil dihapus.';

    public const NOTHING_READ_MESSAGE = 'Tidak ada notifikasi yang sudah dibaca untuk dihapus.';

    /** [TC-PBI41-008] Data yang ditunjuk notifikasi sudah dihapus atau tidak lagi dapat diakses. */
    public const RELATED_UNAVAILABLE_MESSAGE = 'Data terkait notifikasi ini sudah tidak tersedia.';

    /**
     * [TC-PBI41-012] Membuat satu notifikasi. Pesan dipotong 255 karakter (per karakter, bukan byte).
     * Bila dipanggil di dalam DB::transaction, notifikasi ikut dibatalkan saat transaksi gagal.
     */
    public function send(User|int $user, string $type, string $message): Notification
    {
        return $this->sendAbout($user, ['type' => $type, 'message' => $message]);
    }

    /**
     * Seperti send(), dengan data terkait agar notifikasi bisa dibuka ke halaman tujuannya.
     *
     * @param  array{type: string, message: string, related_type?: ?string, related_id?: ?int}  $isi
     */
    public function sendAbout(User|int $user, array $isi): Notification
    {
        return Notification::create([
            'user_id' => $user instanceof User ? $user->id : $user,
            'type' => $isi['type'],
            'message' => mb_substr($isi['message'], 0, self::MAX_MESSAGE),
            'related_type' => $isi['related_type'] ?? null,
            'related_id' => $isi['related_id'] ?? null,
            'is_read' => false,
        ]);
    }

    /** Menormalkan nilai filter dari query string; nilai tak dikenal dianggap "semua". */
    public function normalizeFilter(?string $filter): string
    {
        return in_array($filter, [self::FILTER_UNREAD, self::FILTER_READ], true) ? $filter : self::FILTER_ALL;
    }

    /** [TC-PBI41-004] Jenis Aktivitas dari query string ?jenis=; nilai tak dikenal dianggap semua jenis (null). */
    public function normalizeType(?string $type): ?string
    {
        return is_string($type) && array_key_exists($type, NotificationPresenter::types()) ? $type : null;
    }

    /** Daftar notifikasi milik pengguna sesuai filter status dan jenis, terbaru di atas. */
    public function paginate(User $user, string $filter, ?string $type = null): LengthAwarePaginator
    {
        $query = $this->ownedBy($user);

        match ($filter) {
            self::FILTER_UNREAD => $query->where('is_read', false),
            self::FILTER_READ => $query->where('is_read', true),
            default => null,
        };

        if ($type !== null) {
            $this->whereType($query, $type);
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /** @return array{semua: int, belum-dibaca: int, sudah-dibaca: int} */
    public function counts(User $user): array
    {
        $all = $this->ownedBy($user)->count();
        $unread = $this->ownedBy($user)->where('is_read', false)->count();

        return [
            self::FILTER_ALL => $all,
            self::FILTER_UNREAD => $unread,
            self::FILTER_READ => $all - $unread,
        ];
    }

    /** Mengambil notifikasi milik pengguna; milik orang lain atau tidak ada -> 404. */
    public function findForUser(User $user, int $id): Notification
    {
        return $this->ownedBy($user)->whereKey($id)->firstOrFail();
    }

    public function markRead(User $user, int $id): Notification
    {
        $notification = $this->findForUser($user, $id);

        if (! $notification->is_read) {
            $notification->is_read = true;
            $notification->save();
        }

        return $notification;
    }

    /** @return int jumlah notifikasi yang berubah menjadi sudah dibaca */
    public function markAllRead(User $user): int
    {
        return $this->ownedBy($user)->where('is_read', false)->update(['is_read' => true]);
    }

    public function delete(User $user, int $id): void
    {
        $this->findForUser($user, $id)->delete();
    }

    /** @return int jumlah notifikasi sudah dibaca yang dihapus */
    public function deleteRead(User $user): int
    {
        return $this->ownedBy($user)->where('is_read', true)->delete();
    }

    /**
     * [TC-PBI41-005..008] Halaman tujuan notifikasi untuk pengguna ini, atau null bila data terkait sudah tidak
     * ada / tidak lagi dapat diakses.
     *   - Kesepakatan  : detail kesepakatan sesuai peran
     *   - Lamaran      : UMKM -> Seleksi Kandidat proyek terkait (/umkm/seleksi?proyek={id}); kandidat -> Lamaran Saya
     *   - Proyek       : Admin -> Moderasi Proyek dengan proyek terpilih (/admin/moderasi-proyek?project={id});
     *                    kandidat -> detail proyek; UMKM -> Proyek Saya
     *   - Profil UMKM  : UMKM -> Profil Usaha; Admin -> detail verifikasi
     */
    public function targetUrl(Notification $notification, User $user): ?string
    {
        $id = $notification->related_id;
        $role = $user->role->value;

        return match (NotificationPresenter::relatedKey($notification->related_type)) {
            'agreement' => ($agreement = $id ? Agreement::find($id) : null) && $user->can('participate', $agreement)
                ? route($role.'.kesepakatan.show', $agreement)
                : null,
            'application' => $this->applicationUrl($id ? Application::with('project.umkmProfile', 'candidateProfile')->find($id) : null, $user),
            'project' => $this->projectUrl($id ? Project::find($id) : null, $user),
            'umkm_profile' => match (true) {
                $user->isUmkm() => route('umkm.profil.edit'),
                $user->isAdmin() && $id && UmkmProfile::whereKey($id)->exists() => route('admin.verifikasi.show', $id),
                default => null,
            },
            default => null,
        };
    }

    /** Lamaran: UMKM pemilik proyek ke Seleksi Kandidat, kandidat pelamar ke Lamaran Saya (ApplicationPolicy). */
    private function applicationUrl(?Application $application, User $user): ?string
    {
        return match (true) {
            $application === null => null,
            $user->isUmkm() => $user->can('view', $application) ? route('umkm.seleksi.index', ['proyek' => $application->project_id]) : null,
            $user->can('own', $application) => route('kandidat.lamaran.index'),
            default => null,
        };
    }

    private function projectUrl(?Project $project, User $user): ?string
    {
        return match (true) {
            $project === null => null,
            $user->isAdmin() => route('admin.moderasi.index', ['project' => $project->id]),
            $user->isKandidat() => route('kandidat.proyek.show', $project),
            $user->isUmkm() => $project->umkmProfile?->ownerId() === (int) $user->id ? route('umkm.proyek.index') : null,
            default => null,
        };
    }

    /** Filter jenis di database, sama dengan label yang tampil (NotificationPresenter::category()). */
    private function whereType(Builder $query, string $type): void
    {
        $like = fn (string $keyword) => '%'.mb_strtolower($keyword).'%';

        $query->where(function (Builder $any) use ($type, $like) {
            foreach (NotificationPresenter::rulesFor($type) as $rule) {
                $any->orWhere(function (Builder $one) use ($rule, $like) {
                    $one->where(fn (Builder $m) => $m
                        ->whereRaw('LOWER(type) LIKE ?', [$like($rule['keyword'])])
                        ->orWhereRaw("LOWER(COALESCE(related_type, '')) LIKE ?", [$like($rule['keyword'])]));

                    foreach ($rule['exclude'] as $other) {
                        $one->whereRaw('LOWER(type) NOT LIKE ?', [$like($other)])
                            ->whereRaw("LOWER(COALESCE(related_type, '')) NOT LIKE ?", [$like($other)]);
                    }
                });
            }
        });
    }

    private function ownedBy(User $user): Builder
    {
        return Notification::query()->where('user_id', $user->id);
    }
}
