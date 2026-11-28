<?php

namespace App\Modules\Portal\Services;

use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Contracts\NotificationInbox;
use App\Modules\Portal\Domain\NotificationChannelResolver;
use App\Modules\Portal\Jobs\DeliverNotificationEmailJob;
use App\Modules\Portal\Models\Notification;
use App\Modules\Portal\Models\NotificationDelivery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

class NotificationService implements NotificationInbox
{
    public function __construct(
        private readonly NotificationChannelResolver $channels,
        private readonly NotificationPreferenceService $preferences,
    ) {}

    public function store(NotificationRequested $event): Notification
    {
        $level = property_exists($event, 'level') && is_string($event->level)
            ? $event->level
            : Notification::LEVEL_INFO;

        $category = property_exists($event, 'category') && is_string($event->category)
            ? $event->category
            : null;

        $idempotencyKey = property_exists($event, 'idempotency_key') && is_string($event->idempotency_key)
            ? $event->idempotency_key
            : null;

        return $this->create(
            userId: $event->user_id,
            sourceModule: $event->source_module,
            title: $event->title,
            message: $event->message,
            url: $event->url,
            level: $level,
            category: $category,
            idempotencyKey: $idempotencyKey,
        );
    }

    public function create(
        int $userId,
        string $sourceModule,
        string $title,
        string $message,
        ?string $url = null,
        string $level = Notification::LEVEL_INFO,
        ?string $category = null,
        ?string $idempotencyKey = null,
    ): Notification {
        if ($idempotencyKey !== null) {
            $existing = Notification::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                return $existing;
            }
        }

        $resolvedCategory = $this->channels->categoryFor($sourceModule, $category);

        try {
            $notification = Notification::query()->create([
                'user_id' => $userId,
                'source_module' => $sourceModule,
                'title' => $title,
                'message' => $message,
                'url' => $url,
                'level' => $level,
                'category' => $resolvedCategory,
                'idempotency_key' => $idempotencyKey,
            ]);
        } catch (QueryException $exception) {
            if ($idempotencyKey !== null && $exception->getCode() === '23505') {
                return Notification::query()->where('idempotency_key', $idempotencyKey)->firstOrFail();
            }

            throw $exception;
        }

        $userPref = $this->preferences->emailPreferenceFor($userId, $resolvedCategory);
        $targetChannels = $this->channels->resolveChannels($level, $resolvedCategory, $userPref);

        NotificationDelivery::query()->create([
            'notification_id' => $notification->id,
            'user_id' => $userId,
            'channel' => NotificationDelivery::CHANNEL_IN_APP,
            'status' => NotificationDelivery::STATUS_TERKIRIM,
            'attempts' => 1,
            'sent_at' => now(),
        ]);

        if (in_array(NotificationDelivery::CHANNEL_EMAIL, $targetChannels, true)) {
            $emailDelivery = NotificationDelivery::query()->create([
                'notification_id' => $notification->id,
                'user_id' => $userId,
                'channel' => NotificationDelivery::CHANNEL_EMAIL,
                'status' => NotificationDelivery::STATUS_ANTRE,
                'attempts' => 0,
            ]);

            DeliverNotificationEmailJob::dispatch($emailDelivery->id)->afterCommit();
        }

        return $notification;
    }

    public function unreadCount(int $userId): int
    {
        return Notification::query()->where('user_id', $userId)->whereNull('read_at')->count();
    }

    /** @return array{all: int, unread: int, important: int} */
    public function countsFor(int $userId): array
    {
        $base = Notification::query()->where('user_id', $userId);

        return [
            'all' => (clone $base)->count(),
            'unread' => (clone $base)->whereNull('read_at')->count(),
            'important' => (clone $base)->where('level', Notification::LEVEL_PENTING)->count(),
        ];
    }

    /** @return Collection<int, Notification> */
    public function latestFor(int $userId, int $limit = 5): Collection
    {
        return Notification::query()->where('user_id', $userId)->latest('id')->limit($limit)->get();
    }

    /** @return LengthAwarePaginator<Notification> */
    public function listFor(int $userId, string $tab = 'semua', int $perPage = 15): LengthAwarePaginator
    {
        $query = Notification::query()->where('user_id', $userId);

        if ($tab === 'belum') {
            $query->whereNull('read_at');
        } elseif ($tab === 'penting') {
            $query->where('level', Notification::LEVEL_PENTING);
        }

        return $query->latest('id')->paginate($perPage);
    }

    public function markAsRead(int $notificationId, int $userId): ?Notification
    {
        $notification = Notification::query()
            ->where('id', $notificationId)
            ->where('user_id', $userId)
            ->first();

        if ($notification === null) {
            return null;
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return $notification;
    }

    public function markAllAsRead(int $userId): int
    {
        return Notification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
