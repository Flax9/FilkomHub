<?php

namespace App\Modules\Portal\Services;

use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Contracts\NotificationInbox;
use App\Modules\Portal\Models\Notification;
use Illuminate\Support\Collection;

class NotificationService implements NotificationInbox
{
    public function store(NotificationRequested $event): Notification
    {
        return Notification::query()->create([
            'user_id' => $event->user_id,
            'source_module' => $event->source_module,
            'title' => $event->title,
            'message' => $event->message,
            'url' => $event->url,
        ]);
    }

    public function unreadCount(int $userId): int
    {
        return Notification::query()->where('user_id', $userId)->whereNull('read_at')->count();
    }

    /** @return Collection<int, Notification> */
    public function latestFor(int $userId, int $limit = 5): Collection
    {
        return Notification::query()->where('user_id', $userId)->latest()->limit($limit)->get();
    }
}
