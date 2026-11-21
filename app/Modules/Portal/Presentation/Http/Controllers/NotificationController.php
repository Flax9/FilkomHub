<?php

namespace App\Modules\Portal\Presentation\Http\Controllers;

use App\Modules\Portal\Infrastructure\Persistence\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pusat notifikasi terpadu (POR-F-13, POR-UC-03). */
final class NotificationController
{
    public function index(Request $request): View
    {
        $notifications = Notification::query()
            ->for((int) $request->user()->getAuthIdentifier())
            ->latest()
            ->paginate(20);

        return view('portal::notifications.index', ['notifications' => $notifications]);
    }

    /** Tandai dibaca lalu buka tautan tujuan (deep link). */
    public function open(Request $request, int $id): RedirectResponse
    {
        $notification = Notification::query()
            ->for((int) $request->user()->getAuthIdentifier())
            ->findOrFail($id);

        $notification->read_at ??= now();
        $notification->save();

        return $notification->tautan
            ? redirect()->to($notification->tautan)
            : redirect()->route('portal.notifikasi');
    }

    public function readAll(Request $request): RedirectResponse
    {
        Notification::query()->for((int) $request->user()->getAuthIdentifier())->unread()->update(['read_at' => now()]);

        return back()->with('toast', ['message' => 'Semua notifikasi ditandai sudah dibaca', 'tone' => 'ok']);
    }
}
