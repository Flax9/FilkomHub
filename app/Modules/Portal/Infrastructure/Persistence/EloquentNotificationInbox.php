<?php

namespace App\Modules\Portal\Infrastructure\Persistence;

use App\Modules\Portal\Application\Ports\NotificationInbox;
use App\Modules\Portal\Contracts\NotificationMessage;
use Illuminate\Support\Facades\DB;

final class EloquentNotificationInbox implements NotificationInbox
{
    public function storeIfNew(NotificationMessage $message): ?int
    {
        // INSERT ... ON CONFLICT (idempotency_key) DO NOTHING RETURNING id:
        // aman terhadap event ganda yang datang bersamaan (PLT-NF-10).
        $row = DB::connection('portal')->selectOne(
            'INSERT INTO notifications (recipient_user_id, sumber, judul, isi, tingkat, tautan, idempotency_key, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, now(), now())
             ON CONFLICT (idempotency_key) DO NOTHING
             RETURNING id',
            [
                $message->recipientUserId,
                $message->source->value,
                $message->title,
                $message->body,
                $message->level->value,
                $message->link,
                $message->idempotencyKey,
            ],
        );

        return $row?->id;
    }

    public function wantsEmail(int $userId, string $category): bool
    {
        $pref = DB::connection('portal')->table('notification_preferences')
            ->where('user_id', $userId)
            ->where('kategori', $category)
            ->where('kanal', 'email')
            ->first(['aktif']);

        return $pref === null || (bool) $pref->aktif;
    }
}
