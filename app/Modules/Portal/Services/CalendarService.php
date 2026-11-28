<?php

namespace App\Modules\Portal\Services;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Domain\GoogleCalendarUrlBuilder;
use App\Modules\Portal\Domain\IcsBuilder;
use App\Modules\Portal\Models\EventReminder;
use App\Modules\Portal\Models\Notification;
use App\Modules\Portal\Models\PortalEvent;
use App\Modules\Portal\Models\Publisher;
use App\Modules\Portal\Models\ServiceUnitMember;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Layanan kalender kegiatan: filter kategori, kelola kegiatan, ekspor .ics,
 * dan pengiriman pengingat H-1 (POR-F-09 s.d. POR-F-12).
 */
class CalendarService
{
    public function __construct(
        private readonly IcsBuilder $ics,
        private readonly GoogleCalendarUrlBuilder $googleCalendar,
        private readonly NotificationService $notifications,
        private readonly AuditLogService $audit,
    ) {}

    public function canManage(User $user): bool
    {
        if ($user->hasRole(Role::ADMIN_PORTAL)) {
            return true;
        }

        $hasPublisher = Publisher::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->whereIn('publisher_type', [Publisher::TYPE_HUMAS, Publisher::TYPE_UNIT])
            ->exists();

        if ($hasPublisher) {
            return true;
        }

        return ServiceUnitMember::query()
            ->where('user_id', $user->id)
            ->whereHas('serviceUnit', fn ($q) => $q->where('code', 'LAY-01')->where('is_active', true))
            ->exists();
    }

    /** @return Collection<int, PortalEvent> */
    public function listEvents(
        ?string $category = null,
        ?CarbonInterface $from = null,
        ?CarbonInterface $to = null,
        bool $includeCancelled = false,
    ): Collection {
        $query = PortalEvent::query()->orderBy('starts_at');

        if (! $includeCancelled) {
            $query->where('status', PortalEvent::STATUS_AKTIF);
        }

        if ($category !== null && $category !== '') {
            $query->where('category', $category);
        }

        if ($from !== null) {
            $query->where('ends_at', '>=', $from);
        }

        if ($to !== null) {
            $query->where('starts_at', '<=', $to);
        }

        return $query->get();
    }

    public function nextUpcomingEvent(?CarbonInterface $now = null): ?PortalEvent
    {
        $ref = $now ?? now();

        return PortalEvent::query()
            ->where('status', PortalEvent::STATUS_AKTIF)
            ->where('ends_at', '>=', $ref)
            ->orderBy('starts_at')
            ->first();
    }

    /** @return list<int> */
    public function remindedEventIdsFor(int $userId): array
    {
        return EventReminder::query()
            ->where('user_id', $userId)
            ->pluck('event_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function toggleReminder(PortalEvent $event, User $user): bool
    {
        if ($event->status === PortalEvent::STATUS_DIBATALKAN) {
            throw new InvalidArgumentException('Kegiatan yang dibatalkan tidak dapat dipasangi pengingat.');
        }

        $existing = EventReminder::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return false;
        }

        EventReminder::query()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
        ]);

        return true;
    }

    /**
     * @param  array{
     *     title: string,
     *     description?: ?string,
     *     category: string,
     *     location?: ?string,
     *     starts_at: string,
     *     ends_at: string,
     *     is_all_day?: bool
     * }  $data
     */
    public function createEvent(User $actor, array $data): PortalEvent
    {
        if (! $this->canManage($actor)) {
            throw new InvalidArgumentException('Anda tidak berwenang mengelola kalender kegiatan.');
        }

        return DB::transaction(function () use ($actor, $data): PortalEvent {
            $event = PortalEvent::query()->create([
                'created_by' => $actor->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'category' => $data['category'],
                'location' => $data['location'] ?? null,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'is_all_day' => (bool) ($data['is_all_day'] ?? false),
                'status' => PortalEvent::STATUS_AKTIF,
            ]);

            $this->audit->record(
                $actor->id,
                'event.created',
                'event',
                $event->id,
                null,
                $event->only(['title', 'category', 'location', 'starts_at', 'ends_at', 'is_all_day']),
            );

            return $event;
        });
    }

    /**
     * @param  array{
     *     title: string,
     *     description?: ?string,
     *     category: string,
     *     location?: ?string,
     *     starts_at: string,
     *     ends_at: string,
     *     is_all_day?: bool
     * }  $data
     */
    public function updateEvent(User $actor, PortalEvent $event, array $data): PortalEvent
    {
        if (! $this->canManage($actor)) {
            throw new InvalidArgumentException('Anda tidak berwenang mengelola kalender kegiatan.');
        }

        $old = $event->only(['title', 'category', 'location', 'starts_at', 'ends_at', 'is_all_day']);

        return DB::transaction(function () use ($actor, $event, $data, $old): PortalEvent {
            $event->update([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'category' => $data['category'],
                'location' => $data['location'] ?? null,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'is_all_day' => (bool) ($data['is_all_day'] ?? false),
            ]);

            $this->audit->record(
                $actor->id,
                'event.updated',
                'event',
                $event->id,
                $old,
                $event->only(['title', 'category', 'location', 'starts_at', 'ends_at', 'is_all_day']),
            );

            return $event;
        });
    }

    public function cancelEvent(User $actor, PortalEvent $event): PortalEvent
    {
        if (! $this->canManage($actor)) {
            throw new InvalidArgumentException('Anda tidak berwenang mengelola kalender kegiatan.');
        }

        $oldStatus = $event->status;

        DB::transaction(function () use ($actor, $event, $oldStatus): void {
            $event->update(['status' => PortalEvent::STATUS_DIBATALKAN]);

            $this->audit->record(
                $actor->id,
                'event.cancelled',
                'event',
                $event->id,
                ['status' => $oldStatus],
                ['status' => PortalEvent::STATUS_DIBATALKAN],
            );
        });

        $remindedUsers = EventReminder::query()
            ->where('event_id', $event->id)
            ->pluck('user_id');

        foreach ($remindedUsers as $userId) {
            $this->notifications->create(
                userId: (int) $userId,
                sourceModule: 'portal',
                title: "Kegiatan dibatalkan: {$event->title}",
                message: 'Kegiatan yang Anda tandai di kalender telah dibatalkan.',
                url: route('portal.calendar'),
                level: Notification::LEVEL_INFO,
                category: $event->category === 'LO/LSO' ? 'Kegiatan LO/LSO' : 'Pengumuman umum',
                idempotencyKey: "portal:event-cancelled:{$event->id}:user:{$userId}",
            );
        }

        return $event;
    }

    /** @return array{filename: string, content: string} */
    public function buildIcs(PortalEvent $event): array
    {
        $content = $this->ics->buildEvent(
            uid: "filkomhub-event-{$event->id}@filkom.ub.ac.id",
            title: $event->title,
            startsAt: $event->starts_at,
            endsAt: $event->ends_at,
            isAllDay: $event->is_all_day,
            location: $event->location,
            description: $event->description,
            status: $event->status,
        );

        return [
            'filename' => $this->ics->filenameFor($event->title),
            'content' => $content,
        ];
    }

    public function googleCalendarUrl(PortalEvent $event): string
    {
        return $this->googleCalendar->build(
            title: $event->title,
            startsAt: $event->starts_at,
            endsAt: $event->ends_at,
            isAllDay: $event->is_all_day,
            location: $event->location,
            description: $event->description,
        );
    }

    public function sendDueReminders(?CarbonInterface $now = null): int
    {
        $ref = $now ?? now();
        $horizon = $ref->toImmutable()->addDay();

        $reminders = EventReminder::query()
            ->with('event')
            ->whereNull('reminded_at')
            ->whereHas('event', function ($q) use ($ref, $horizon): void {
                $q->where('status', PortalEvent::STATUS_AKTIF)
                    ->where('starts_at', '>', $ref)
                    ->where('starts_at', '<=', $horizon);
            })
            ->get();

        $sent = 0;

        foreach ($reminders as $reminder) {
            $event = $reminder->event;
            if ($event === null) {
                continue;
            }

            $timeLabel = $event->is_all_day
                ? 'Sepanjang hari'
                : $event->starts_at->format('H.i').' WIB';
            $locationPart = $event->location ? " di {$event->location}" : '';

            $this->notifications->create(
                userId: $reminder->user_id,
                sourceModule: 'portal',
                title: "Pengingat besok: {$event->title}",
                message: "Kegiatan berlangsung {$event->starts_at->translatedFormat('d M Y')} ({$timeLabel}){$locationPart}.",
                url: route('portal.calendar'),
                level: Notification::LEVEL_INFO,
                category: $event->category === 'LO/LSO' ? 'Kegiatan LO/LSO' : 'Pengumuman umum',
                idempotencyKey: "portal:event-reminder:{$event->id}:user:{$reminder->user_id}",
            );

            $reminder->update(['reminded_at' => $ref]);
            $sent++;
        }

        return $sent;
    }
}
