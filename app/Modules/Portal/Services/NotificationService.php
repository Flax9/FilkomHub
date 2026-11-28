<?php

namespace App\Modules\Portal\Services;

use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Contracts\NotificationInbox;
use App\Modules\Portal\Models\Notification;
use Illuminate\Support\Collection;

class NotificationService implements NotificationInbox
{
    /** Idempoten: event dengan idempotency_key yang sudah tersimpan tidak dibuat ulang. */
    public function store(NotificationRequested $event): Notification
    {
        $attributes = [
            'user_id' => $event->user_id,
            'source_module' => $event->source_module,
            'level' => $event->level,
            'title' => $event->title,
            'message' => $event->message,
            'url' => $event->url,
        ];

        if ($event->idempotency_key === null) {
            return Notification::query()->create($attributes);
        }

        // createOrFirst bersandar pada unique index, aman bila dua event sama tiba bersamaan.
        return Notification::query()->createOrFirst(['idempotency_key' => $event->idempotency_key], $attributes);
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
