<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use App\Support\NotificationPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * [PBI-41] Melihat dan mengelola notifikasi aktivitas (Admin, UMKM, Kandidat).
 *
 *   index        : daftar notifikasi + tab Semua / Belum Dibaca / Sudah Dibaca
 *   open         : membuka notifikasi -> ditandai dibaca, lalu diarahkan ke halaman aktivitas terkait
 *   markRead     : tandai satu notifikasi sudah dibaca
 *   markAllRead  : tandai semua notifikasi sudah dibaca
 *   destroy      : hapus satu notifikasi
 *   destroyRead  : hapus semua notifikasi yang sudah dibaca
 *
 * Satu controller untuk semua peran (route notifikasi.* tanpa prefiks peran). Kepemilikan notifikasi
 * diperiksa di NotificationService: notifikasi milik pengguna lain -> 404.
 */
class NotificationController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $filter = $this->notifications->normalizeFilter($request->query('status'));
        $type = $this->notifications->normalizeType($request->query('jenis'));
        $items = $this->notifications->paginate($user, $filter, NotificationService::PER_PAGE, $type);

        // Mis. setelah menghapus item terakhir di halaman terakhir: kembali ke halaman terakhir yang masih ada.
        if ($items->isEmpty() && $items->currentPage() > 1 && $items->lastPage() >= 1) {
            return redirect()->to($items->url($items->lastPage()));
        }

        return view('notifikasi.index', [
            'filter' => $filter,
            'type' => $type,
            'types' => NotificationPresenter::types(),
            'items' => $items,
            'counts' => $this->notifications->counts($user),
            'tabs' => [
                NotificationService::FILTER_ALL => 'Semua',
                NotificationService::FILTER_UNREAD => 'Belum Dibaca',
                NotificationService::FILTER_READ => 'Sudah Dibaca',
            ],
        ]);
    }

    public function open(Request $request, int $notification): RedirectResponse
    {
        // Notifikasi selalu ditandai dibaca, termasuk bila data terkaitnya sudah tidak ada (TC-PBI41-008).
        $item = $this->notifications->markRead($request->user(), $notification);
        $link = $this->notifications->targetUrl($item, $request->user());

        return $link !== null
            ? redirect()->to($link)
            : redirect()->route('notifikasi.index')->with('warning', NotificationService::RELATED_UNAVAILABLE_MESSAGE);
    }

    public function markRead(Request $request, int $notification): RedirectResponse
    {
        $this->notifications->markRead($request->user(), $notification);

        return back()->with('success', NotificationService::MARKED_READ_MESSAGE);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $changed = $this->notifications->markAllRead($request->user());

        return $changed > 0
            ? back()->with('success', NotificationService::ALL_MARKED_READ_MESSAGE)
            : back()->with('warning', NotificationService::NOTHING_UNREAD_MESSAGE);
    }

    public function destroy(Request $request, int $notification): RedirectResponse
    {
        $this->notifications->delete($request->user(), $notification);

        return back()->with('success', NotificationService::DELETED_MESSAGE);
    }

    public function destroyRead(Request $request): RedirectResponse
    {
        $deleted = $this->notifications->deleteRead($request->user());

        return $deleted > 0
            ? back()->with('success', NotificationService::READ_DELETED_MESSAGE)
            : back()->with('warning', NotificationService::NOTHING_READ_MESSAGE);
    }
}
