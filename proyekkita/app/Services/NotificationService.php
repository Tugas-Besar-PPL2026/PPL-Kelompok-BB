<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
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
    public const PER_PAGE = 15;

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

    public const RELATED_UNAVAILABLE_MESSAGE = 'Halaman aktivitas terkait tidak tersedia untuk notifikasi ini.';

    /** Menormalkan nilai filter dari query string; nilai tak dikenal dianggap "semua". */
    public function normalizeFilter(?string $filter): string
    {
        return in_array($filter, [self::FILTER_UNREAD, self::FILTER_READ], true) ? $filter : self::FILTER_ALL;
    }

    /** Daftar notifikasi milik pengguna sesuai filter, terbaru di atas. */
    public function paginate(User $user, string $filter, int $perPage = self::PER_PAGE): LengthAwarePaginator
    {
        $query = $this->ownedBy($user);

        match ($filter) {
            self::FILTER_UNREAD => $query->where('is_read', false),
            self::FILTER_READ => $query->where('is_read', true),
            default => null,
        };

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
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

    private function ownedBy(User $user): Builder
    {
        return Notification::query()->where('user_id', $user->id);
    }
}
