<?php

namespace App\Modules\Portal\Services;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Domain\AudienceResolver;
use App\Modules\Portal\Models\Announcement;
use App\Modules\Portal\Models\AnnouncementAudience;
use App\Modules\Portal\Models\AnnouncementRead;
use App\Modules\Portal\Models\Notification;
use App\Modules\Portal\Models\Publisher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Layanan bisnis pengumuman tertarget, statistik baca, persetujuan LO/LSO, dan hak penerbit.
 */
class AnnouncementService
{
    public function __construct(
        private readonly AudienceResolver $audience,
        private readonly NotificationService $notifications,
        private readonly AuditLogService $audit,
    ) {}

    public function publishDueScheduled(): int
    {
        $dueIds = Announcement::query()
            ->where('status', Announcement::STATUS_TERJADWAL)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->pluck('id');

        $count = 0;

        foreach ($dueIds as $id) {
            $updated = Announcement::query()
                ->where('id', $id)
                ->where('status', Announcement::STATUS_TERJADWAL)
                ->update(['status' => Announcement::STATUS_TERBIT]);

            if ($updated > 0) {
                $announcement = Announcement::query()->with(['publisher', 'audiences'])->find($id);
                if ($announcement !== null) {
                    $this->fanoutNotifications($announcement);
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * @param  array{q?: string, category?: string, date_from?: string, date_to?: string}  $filters
     * @return Collection<int, Announcement>
     */
    public function visibleFor(User $user, array $filters = []): Collection
    {
        $this->publishDueScheduled();

        $profile = $this->userProfile($user);
        $today = now()->toDateString();

        $query = Announcement::query()
            ->with(['publisher', 'audiences'])
            ->where('status', Announcement::STATUS_TERBIT)
            ->where(function ($q): void {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            })
            ->where(function ($q) use ($today): void {
                $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', $today);
            });

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('published_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('published_at', '<=', $filters['date_to']);
        }

        if (! empty($filters['q'])) {
            $term = '%'.mb_strtolower(trim((string) $filters['q'])).'%';
            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(title) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(body) LIKE ?', [$term]);
            });
        }

        $readIds = AnnouncementRead::query()
            ->where('user_id', $user->id)
            ->pluck('announcement_id')
            ->all();
        $readLookup = array_flip($readIds);

        return $query->get()
            ->filter(fn (Announcement $a) => $this->matchesUserProfile($a, $profile))
            ->each(function (Announcement $a) use ($readLookup): void {
                $a->setAttribute('is_read_by_user', isset($readLookup[$a->id]));
            })
            ->sort(function (Announcement $a, Announcement $b): int {
                $aHot = $a->is_mandatory && ! $a->getAttribute('is_read_by_user');
                $bHot = $b->is_mandatory && ! $b->getAttribute('is_read_by_user');

                if ($aHot !== $bHot) {
                    return $aHot ? -1 : 1;
                }

                $aTime = $a->published_at?->getTimestamp() ?? 0;
                $bTime = $b->published_at?->getTimestamp() ?? 0;

                return $bTime <=> $aTime;
            })
            ->values();
    }

    public function canView(User $user, Announcement $announcement): bool
    {
        if ($this->canApproveLolso($user)) {
            return true;
        }

        $publisher = $this->publisherFor($user);
        if ($publisher !== null && $publisher->id === $announcement->publisher_id) {
            return true;
        }

        if ($announcement->status !== Announcement::STATUS_TERBIT) {
            return false;
        }

        if ($announcement->published_at !== null && $announcement->published_at->isFuture()) {
            return false;
        }

        $announcement->loadMissing('audiences');

        return $this->matchesUserProfile($announcement, $this->userProfile($user));
    }

    public function markRead(Announcement $announcement, User $user): void
    {
        AnnouncementRead::query()->insertOrIgnore([
            'announcement_id' => $announcement->id,
            'user_id' => $user->id,
            'read_at' => now(),
        ]);

        Notification::query()
            ->where('user_id', $user->id)
            ->where('idempotency_key', $this->announcementNotificationKey($announcement->id, $user->id))
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function isReadBy(Announcement $announcement, User $user): bool
    {
        return AnnouncementRead::query()
            ->where('announcement_id', $announcement->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    /** @return array{recipients: int, readers: int, percentage: int} */
    public function readStatistics(Announcement $announcement): array
    {
        $recipients = max(0, (int) $announcement->estimated_recipients);
        $readers = AnnouncementRead::query()
            ->where('announcement_id', $announcement->id)
            ->count();

        $percentage = $recipients > 0
            ? min(100, (int) round(($readers / $recipients) * 100))
            : 0;

        return compact('recipients', 'readers', 'percentage');
    }

    public function publisherFor(User $user): ?Publisher
    {
        return Publisher::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->first();
    }

    public function canManage(User $user): bool
    {
        return $user->hasRole(Role::ADMIN_PORTAL) || $this->publisherFor($user) !== null;
    }

    public function canApproveLolso(User $user): bool
    {
        if ($user->hasRole(Role::ADMIN_PORTAL)) {
            return true;
        }

        $publisher = $this->publisherFor($user);

        return $publisher !== null && $publisher->publisher_type === Publisher::TYPE_HUMAS;
    }

    /**
     * @param  array{
     *     title: string,
     *     body: string,
     *     category: string,
     *     prodi: string,
     *     angkatan: string,
     *     role: string,
     *     is_mandatory?: bool,
     *     publish_mode?: string,
     *     published_at?: ?string,
     *     expires_at?: ?string
     * }  $input
     */
    public function create(User $actor, Publisher $publisher, array $input, ?UploadedFile $attachment = null): Announcement
    {
        $this->audience->assertWithinScope(
            $publisher->publisher_type,
            $publisher->scope_type,
            $publisher->scope_value,
            $input['prodi'],
            $input['role'],
        );

        $isLolso = $publisher->publisher_type === Publisher::TYPE_LOLSO;
        $isScheduled = ($input['publish_mode'] ?? 'now') === 'later' && ! empty($input['published_at']);
        $publishedAt = $isScheduled ? Carbon::parse((string) $input['published_at']) : now();

        $status = match (true) {
            $isLolso => Announcement::STATUS_MENUNGGU,
            $isScheduled && $publishedAt->isFuture() => Announcement::STATUS_TERJADWAL,
            default => Announcement::STATUS_TERBIT,
        };

        $attachmentMeta = $this->storeAttachment($attachment);
        $estimated = $this->audience->estimateRecipients($input['prodi'], $input['angkatan'], $input['role']);

        $announcement = DB::transaction(function () use ($publisher, $input, $status, $publishedAt, $estimated, $attachmentMeta, $actor): Announcement {
            $announcement = Announcement::query()->create([
                'publisher_id' => $publisher->id,
                'title' => $input['title'],
                'body' => $input['body'],
                'category' => $input['category'],
                'is_mandatory' => (bool) ($input['is_mandatory'] ?? false),
                'status' => $status,
                'attachment_path' => $attachmentMeta['path'] ?? null,
                'attachment_name' => $attachmentMeta['name'] ?? null,
                'attachment_mime' => $attachmentMeta['mime'] ?? null,
                'attachment_size' => $attachmentMeta['size'] ?? null,
                'estimated_recipients' => $estimated,
                'published_at' => $publishedAt,
                'expires_at' => ! empty($input['expires_at']) ? $input['expires_at'] : null,
            ]);

            AnnouncementAudience::query()->create([
                'announcement_id' => $announcement->id,
                'prodi' => $input['prodi'],
                'angkatan' => $input['angkatan'],
                'role' => $input['role'],
            ]);

            $this->audit->record(
                $actor->id,
                'announcement.created',
                'announcement',
                $announcement->id,
                null,
                [
                    'title' => $announcement->title,
                    'status' => $announcement->status,
                    'prodi' => $input['prodi'],
                    'angkatan' => $input['angkatan'],
                    'role' => $input['role'],
                ],
            );

            return $announcement;
        });

        $announcement->load(['publisher', 'audiences']);

        if ($announcement->status === Announcement::STATUS_TERBIT) {
            $this->fanoutNotifications($announcement);
        }

        return $announcement;
    }

    public function approveLolso(User $approver, Announcement $announcement): Announcement
    {
        if (! $this->canApproveLolso($approver)) {
            throw new InvalidArgumentException('Anda tidak berwenang menyetujui pengumuman LO/LSO.');
        }

        $nextStatus = ($announcement->published_at !== null && $announcement->published_at->isFuture())
            ? Announcement::STATUS_TERJADWAL
            : Announcement::STATUS_TERBIT;

        $oldStatus = $announcement->status;

        DB::transaction(function () use ($announcement, $approver, $nextStatus, $oldStatus): void {
            $announcement->update([
                'status' => $nextStatus,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'rejection_reason' => null,
            ]);

            $this->audit->record(
                $approver->id,
                'announcement.approved',
                'announcement',
                $announcement->id,
                ['status' => $oldStatus],
                ['status' => $nextStatus],
            );
        });

        $announcement->load(['publisher', 'audiences']);

        if ($announcement->publisher !== null) {
            $this->notifications->create(
                userId: $announcement->publisher->user_id,
                sourceModule: 'portal',
                title: 'Pengumuman LO/LSO disetujui',
                message: "Pengumuman \"{$announcement->title}\" disetujui Humas.",
                url: route('portal.announcements.show', $announcement),
                level: Notification::LEVEL_INFO,
                category: 'Kegiatan LO/LSO',
                idempotencyKey: "portal:lolso-approved:{$announcement->id}",
            );
        }

        if ($nextStatus === Announcement::STATUS_TERBIT) {
            $this->fanoutNotifications($announcement);
        }

        return $announcement;
    }

    public function rejectLolso(User $approver, Announcement $announcement, string $reason): Announcement
    {
        if (! $this->canApproveLolso($approver)) {
            throw new InvalidArgumentException('Anda tidak berwenang menolak pengumuman LO/LSO.');
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        $oldStatus = $announcement->status;

        DB::transaction(function () use ($announcement, $approver, $trimmedReason, $oldStatus): void {
            $announcement->update([
                'status' => Announcement::STATUS_DITOLAK,
                'rejection_reason' => $trimmedReason,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            $this->audit->record(
                $approver->id,
                'announcement.rejected',
                'announcement',
                $announcement->id,
                ['status' => $oldStatus],
                ['status' => Announcement::STATUS_DITOLAK, 'reason' => $trimmedReason],
            );
        });

        $announcement->loadMissing('publisher');

        if ($announcement->publisher !== null) {
            $this->notifications->create(
                userId: $announcement->publisher->user_id,
                sourceModule: 'portal',
                title: 'Usulan kegiatan LO/LSO ditolak',
                message: "Pengajuan \"{$announcement->title}\" ditolak: {$trimmedReason}",
                url: route('portal.manage.announcements', ['tab' => 'lolso']),
                level: Notification::LEVEL_PENTING,
                category: 'Kegiatan LO/LSO',
                idempotencyKey: "portal:lolso-rejected:{$announcement->id}",
            );
        }

        return $announcement;
    }

    /**
     * @param  array{
     *     user_id: int,
     *     publisher_type: string,
     *     organization_name?: ?string,
     *     scope_type: string,
     *     scope_value?: ?string,
     *     is_active?: bool
     * }  $data
     */
    public function upsertPublisher(User $admin, array $data): Publisher
    {
        $publisher = Publisher::query()->updateOrCreate(
            ['user_id' => $data['user_id']],
            [
                'publisher_type' => $data['publisher_type'],
                'organization_name' => $data['organization_name'] ?? null,
                'scope_type' => $data['scope_type'],
                'scope_value' => $data['scope_value'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ],
        );

        $this->audit->record(
            $admin->id,
            'publisher.saved',
            'publisher',
            $publisher->id,
            null,
            $publisher->only(['user_id', 'publisher_type', 'organization_name', 'scope_type', 'scope_value', 'is_active']),
        );

        return $publisher;
    }

    public function transferLolsoPublisher(User $admin, Publisher $publisher, int $newUserId): Publisher
    {
        $oldUserId = $publisher->user_id;

        $publisher->update(['user_id' => $newUserId]);

        $this->audit->record(
            $admin->id,
            'publisher.transferred',
            'publisher',
            $publisher->id,
            ['user_id' => $oldUserId],
            ['user_id' => $newUserId],
        );

        return $publisher;
    }

    /** @return Collection<int, Announcement> */
    public function listForManagement(User $user): Collection
    {
        $this->publishDueScheduled();

        $query = Announcement::query()
            ->with(['publisher', 'audiences'])
            ->withCount('reads')
            ->latest('published_at')
            ->latest('id');

        if (! $this->canApproveLolso($user)) {
            $publisher = $this->publisherFor($user);
            if ($publisher === null) {
                return collect();
            }
            $query->where('publisher_id', $publisher->id);
        }

        return $query->get();
    }

    /** @return Collection<int, Announcement> */
    public function lolsoQueue(): Collection
    {
        return Announcement::query()
            ->with(['publisher', 'audiences'])
            ->whereHas('publisher', fn ($q) => $q->where('publisher_type', Publisher::TYPE_LOLSO))
            ->latest('id')
            ->get();
    }

    /** @return array{prodi: ?string, angkatan: ?string, role_group: string} */
    public function userProfile(User $user): array
    {
        $explicitProdi = $user->getAttribute('prodi');
        $explicitAngkatan = $user->getAttribute('angkatan');

        return $this->audience->extractUserProfile(
            $user->role,
            $user->nim_nip,
            is_string($explicitProdi) ? $explicitProdi : null,
            $explicitAngkatan !== null ? (string) $explicitAngkatan : null,
        );
    }

    private function matchesUserProfile(Announcement $announcement, array $profile): bool
    {
        if ($announcement->audiences->isEmpty()) {
            return true;
        }

        return $announcement->audiences->contains(fn (AnnouncementAudience $aud) => $this->audience->matchesAudience(
            $profile,
            $aud->prodi,
            $aud->angkatan,
            $aud->role,
        ));
    }

    private function fanoutNotifications(Announcement $announcement): void
    {
        $announcement->loadMissing(['publisher', 'audiences']);
        $senderUserId = $announcement->publisher?->user_id;

        $level = $announcement->is_mandatory ? Notification::LEVEL_PENTING : Notification::LEVEL_INFO;
        $category = match (true) {
            $announcement->is_mandatory => 'Pengumuman Wajib',
            $announcement->category === 'Kegiatan LO/LSO' => 'Kegiatan LO/LSO',
            default => 'Pengumuman umum',
        };
        $prefix = $announcement->is_mandatory ? 'Pengumuman Wajib: ' : 'Pengumuman: ';
        $senderName = $announcement->publisher?->displayName() ?? 'Portal FILKOM';

        User::query()->chunkById(200, function (Collection $users) use ($announcement, $senderUserId, $level, $category, $prefix, $senderName): void {
            foreach ($users as $recipient) {
                if ($senderUserId !== null && $recipient->id === $senderUserId) {
                    continue;
                }

                if (! $this->matchesUserProfile($announcement, $this->userProfile($recipient))) {
                    continue;
                }

                $this->notifications->create(
                    userId: $recipient->id,
                    sourceModule: 'portal',
                    title: $prefix.$announcement->title,
                    message: $senderName,
                    url: route('portal.announcements.show', $announcement),
                    level: $level,
                    category: $category,
                    idempotencyKey: $this->announcementNotificationKey($announcement->id, $recipient->id),
                );
            }
        });
    }

    private function announcementNotificationKey(int $announcementId, int $userId): string
    {
        return "portal:announcement:{$announcementId}:user:{$userId}";
    }

    /** @return array{path?: string, name?: string, mime?: string, size?: int} */
    private function storeAttachment(?UploadedFile $file): array
    {
        if ($file === null) {
            return [];
        }

        $path = $file->store('portal/announcements', 'local');

        return [
            'path' => $path,
            'name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType() ?: 'application/octet-stream',
            'size' => (int) ($file->getSize() ?? 0),
        ];
    }
}
