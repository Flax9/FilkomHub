<?php

namespace App\Modules\Portal\Services;

use App\Core\Contracts\Events\EscalationTicketRequested;
use App\Core\Contracts\FacilityLinks;
use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Domain\AudienceResolver;
use App\Modules\Portal\Domain\TicketRouter;
use App\Modules\Portal\Domain\TicketStatePolicy;
use App\Modules\Portal\Models\ChatbotLog;
use App\Modules\Portal\Models\Notification;
use App\Modules\Portal\Models\PortalEvent;
use App\Modules\Portal\Models\Rating;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\ServiceUnitMember;
use App\Modules\Portal\Models\Ticket;
use App\Modules\Portal\Models\TicketAttachment;
use App\Modules\Portal\Models\TicketCategory;
use App\Modules\Portal\Models\TicketComment;
use App\Modules\Portal\Models\TicketHistory;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Layanan bisnis helpdesk tiket: pengajuan, routing, triase, komentar, perubahan status,
 * pemindahan unit, deteksi lewat SLA, buka kembali <= 7 hari, dan rating
 * (POR-F-18 s.d. POR-F-28, POR-F-33, POR-F-38, POR-F-39).
 */
class TicketService
{
    private const MAX_COMMENT_ATTACHMENTS = 2;

    private const MAX_COMMENT_ATTACHMENT_BYTES = 5 * 1024 * 1024;

    public function __construct(
        private readonly TicketRouter $router,
        private readonly TicketStatePolicy $statePolicy,
        private readonly AudienceResolver $audience,
        private readonly NotificationService $notifications,
        private readonly AuditLogService $audit,
        private readonly FacilityLinks $facilityLinks,
    ) {}

    public function generateTicketNumber(): string
    {
        $prefix = 'TK-'.now()->format('ym').'-';

        do {
            $candidate = $prefix.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (Ticket::query()->where('ticket_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * Mengambil daftar tanggal libur (Y-m-d) dari agenda portal kategori 'Libur' berstatus 'Aktif'
     * yang beririsan dengan rentang [$from, $from + $horizonDays].
     *
     * @return list<string>
     */
    public function upcomingHolidayDates(?CarbonInterface $from = null, int $horizonDays = 60): array
    {
        $start = ($from ?? now())->toImmutable()->startOfDay();
        $end = $start->addDays(max(1, $horizonDays))->endOfDay();

        $events = PortalEvent::query()
            ->where('category', 'Libur')
            ->where('status', PortalEvent::STATUS_AKTIF)
            ->where('starts_at', '<=', $end)
            ->where(function ($query) use ($start): void {
                $query->where('ends_at', '>=', $start)
                    ->orWhere(function ($q) use ($start): void {
                        $q->whereNull('ends_at')->where('starts_at', '>=', $start);
                    });
            })
            ->get(['starts_at', 'ends_at']);

        $dates = [];
        foreach ($events as $event) {
            $cursor = $event->starts_at->toImmutable()->startOfDay();
            $eventEnd = ($event->ends_at ?? $event->starts_at)->toImmutable()->startOfDay();

            if ($cursor->lessThan($start)) {
                $cursor = $start;
            }
            if ($eventEnd->greaterThan($end->startOfDay())) {
                $eventEnd = $end->startOfDay();
            }

            while ($cursor->lessThanOrEqualTo($eventEnd)) {
                $dates[$cursor->format('Y-m-d')] = true;
                $cursor = $cursor->addDay();
            }
        }

        $result = array_keys($dates);
        sort($result);

        return $result;
    }

    /**
     * @return array{
     *     redirect_url: ?string,
     *     redirect_label: ?string,
     *     service_unit_id: ?int,
     *     service_unit_name: ?string,
     *     service_unit_code: ?string,
     *     service_unit_location: ?string,
     *     service_unit_hours: ?string,
     *     sla_business_days: int,
     *     sla_hours: int,
     *     estimated_sla_due_at: ?CarbonImmutable,
     *     needs_triage: bool
     * }
     */
    public function previewRouting(int $categoryId, User $requester, ?string $overrideProdi = null, ?string $roomCode = null): array
    {
        $category = TicketCategory::query()
            ->with(['routingRules' => fn ($q) => $q->where('is_active', true)])
            ->find($categoryId);

        if ($category === null) {
            $now = now();

            return [
                'redirect_url' => null,
                'redirect_label' => null,
                'service_unit_id' => null,
                'service_unit_name' => null,
                'service_unit_code' => null,
                'service_unit_location' => null,
                'service_unit_hours' => null,
                'sla_business_days' => 3,
                'sla_hours' => 72,
                'estimated_sla_due_at' => $this->router->calculateSlaDeadline($now, 3, $this->upcomingHolidayDates($now)),
                'needs_triage' => true,
            ];
        }

        if ($overrideProdi !== null && $overrideProdi !== '') {
            $effectiveProdi = $overrideProdi === 'Lainnya' ? null : $overrideProdi;
        } else {
            $profile = $this->audience->extractUserProfile(
                $requester->role,
                $requester->nim_nip,
                is_string($requester->getAttribute('prodi')) ? $requester->getAttribute('prodi') : null,
            );
            $effectiveProdi = $profile['prodi'];
        }

        $resolved = $this->router->resolve(
            $category->only(['redirect_url', 'redirect_label', 'route_by_prodi']),
            $category->routingRules->map(fn ($r) => $r->only(['service_unit_id', 'prodi', 'sla_business_days', 'sla_hours', 'is_active']))->all(),
            $effectiveProdi,
        );

        if ($category->slug === 'ruang') {
            $resolved['redirect_url'] = $this->facilityLinks->bookingForm($roomCode, FacilityLinks::SOURCE_HELPDESK);
        } elseif ($category->slug === 'kerusakan') {
            $resolved['redirect_url'] = $this->facilityLinks->damageReportForm($roomCode, FacilityLinks::SOURCE_HELPDESK);
        }

        $unit = $resolved['service_unit_id'] !== null
            ? ServiceUnit::query()->find($resolved['service_unit_id'])
            : null;

        $estimatedSlaDueAt = null;
        if ($resolved['redirect_url'] === null) {
            $now = now();
            $estimatedSlaDueAt = $this->router->calculateSlaDeadline(
                $now,
                max(1, $resolved['sla_business_days']),
                $this->upcomingHolidayDates($now),
            );
        }

        return [
            ...$resolved,
            'service_unit_name' => $unit?->name,
            'service_unit_code' => $unit?->code,
            'service_unit_location' => is_string($unit?->getAttribute('location')) ? $unit->getAttribute('location') : null,
            'service_unit_hours' => is_string($unit?->getAttribute('operational_hours')) ? $unit->getAttribute('operational_hours') : null,
            'estimated_sla_due_at' => $estimatedSlaDueAt,
        ];
    }

    /**
     * Mengembalikan daftar ID penerima notifikasi untuk suatu unit layanan:
     * koordinator unit -> seluruh anggota unit -> fallback Admin Portal.
     *
     * @return list<int>
     */
    public function resolveUnitRecipientIds(?int $serviceUnitId): array
    {
        $recipientIds = [];

        if ($serviceUnitId !== null) {
            $recipientIds = ServiceUnitMember::query()
                ->where('service_unit_id', $serviceUnitId)
                ->where('is_coordinator', true)
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if ($recipientIds === []) {
                $recipientIds = ServiceUnitMember::query()
                    ->where('service_unit_id', $serviceUnitId)
                    ->pluck('user_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }
        }

        if ($recipientIds === []) {
            $recipientIds = User::query()
                ->where('role', Role::ADMIN_PORTAL)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return array_values(array_unique($recipientIds));
    }

    /** @return Collection<int, Ticket> */
    public function findActiveDuplicates(int $userId, int $categoryId): Collection
    {
        return Ticket::query()
            ->with(['category', 'serviceUnit'])
            ->where('student_id', $userId)
            ->where('category_id', $categoryId)
            ->where('status', '!=', Ticket::STATUS_SELESAI)
            ->where('created_at', '>=', now()->subDays(14))
            ->latest('created_at')
            ->get();
    }

    /**
     * @param  array{category_id: int, topic: string, description: string, service_type?: ?string, requester_prodi?: ?string, chatbot_log_id?: ?int}  $data
     * @param  list<UploadedFile>  $attachments
     */
    public function createTicket(User $requester, array $data, array $attachments = []): Ticket
    {
        if (count($attachments) > 3) {
            throw new InvalidArgumentException('Maksimal 3 berkas lampiran per tiket.');
        }

        $category = TicketCategory::query()
            ->with(['routingRules' => fn ($q) => $q->where('is_active', true)])
            ->findOrFail($data['category_id']);

        $profile = $this->audience->extractUserProfile(
            $requester->role,
            $requester->nim_nip,
            is_string($requester->getAttribute('prodi')) ? $requester->getAttribute('prodi') : null,
        );
        $requesterProdi = ! empty($data['requester_prodi'])
            ? (string) $data['requester_prodi']
            : ($profile['prodi'] ?? 'Lainnya');
        $serviceType = ! empty($data['service_type'])
            ? (string) $data['service_type']
            : Ticket::SERVICE_TYPE_BANTUAN;

        $routing = $this->previewRouting($category->id, $requester, $requesterProdi);

        if ($routing['redirect_url'] !== null) {
            throw new InvalidArgumentException('Kategori ini ditangani modul Facility tanpa membuat tiket helpdesk.');
        }

        $ticketNumber = $this->generateTicketNumber();
        $now = now();
        $slaDueAt = $this->router->calculateSlaDeadline(
            $now,
            max(1, $routing['sla_business_days']),
            $this->upcomingHolidayDates($now),
        );
        $chatbotLogId = isset($data['chatbot_log_id']) && $data['chatbot_log_id'] !== ''
            ? (int) $data['chatbot_log_id']
            : null;

        $ticket = DB::transaction(function () use ($requester, $category, $data, $routing, $ticketNumber, $now, $slaDueAt, $attachments, $serviceType, $requesterProdi, $chatbotLogId): Ticket {
            $ticket = Ticket::query()->create([
                'ticket_number' => $ticketNumber,
                'student_id' => $requester->id,
                'source_module' => 'portal',
                'category_id' => $category->id,
                'service_unit_id' => $routing['service_unit_id'],
                'service_type' => $serviceType,
                'requester_prodi' => $requesterProdi,
                'topic' => $data['topic'],
                'description' => $data['description'],
                'status' => Ticket::STATUS_DIAJUKAN,
                'sla_due_at' => $slaDueAt,
            ]);

            if ($chatbotLogId !== null) {
                ChatbotLog::query()
                    ->where('id', $chatbotLogId)
                    ->where('user_id', $requester->id)
                    ->whereNull('converted_to_ticket_id')
                    ->update(['converted_to_ticket_id' => $ticket->id]);
            }

            foreach ($attachments as $file) {
                $path = $file->store("portal/tickets/{$ticket->id}", 'local');
                TicketAttachment::query()->create([
                    'ticket_id' => $ticket->id,
                    'uploaded_by' => $requester->id,
                    'disk' => 'local',
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                    'size_bytes' => (int) ($file->getSize() ?? 0),
                ]);
            }

            $historyReason = $routing['service_unit_name']
                ? "Tiket diajukan, masuk antrean {$routing['service_unit_name']}"
                : 'Tiket diajukan, masuk antrean triase admin';

            TicketHistory::query()->create([
                'ticket_id' => $ticket->id,
                'actor_user_id' => $requester->id,
                'action' => 'created',
                'status' => Ticket::STATUS_DIAJUKAN,
                'to_unit_id' => $routing['service_unit_id'],
                'reason' => $historyReason,
                'occurred_at' => $now,
            ]);

            $this->audit->record(
                $requester->id,
                'ticket.created',
                'ticket',
                $ticket->id,
                null,
                [
                    'ticket_number' => $ticketNumber,
                    'category_id' => $category->id,
                    'service_unit_id' => $routing['service_unit_id'],
                    'service_type' => $serviceType,
                    'requester_prodi' => $requesterProdi,
                ],
            );

            return $ticket;
        });

        $unitLabel = $routing['service_unit_name'] ?? 'Admin Portal (triase)';

        $this->notifications->create(
            userId: $requester->id,
            sourceModule: 'portal',
            title: "Tiket {$ticketNumber} diterima",
            message: "{$ticket->topic}. Diteruskan ke {$unitLabel}.",
            url: route('portal.tickets.show', $ticket),
            level: Notification::LEVEL_INFO,
            category: 'Tiket helpdesk',
            idempotencyKey: "portal:ticket-created:{$ticket->id}",
        );

        foreach ($this->resolveUnitRecipientIds($routing['service_unit_id']) as $recipientId) {
            if ($recipientId === $requester->id) {
                continue;
            }

            $this->notifications->create(
                userId: $recipientId,
                sourceModule: 'portal',
                title: "Tiket baru {$ticketNumber}",
                message: "{$ticket->topic} ({$unitLabel}).",
                url: route('portal.tickets.show', $ticket),
                level: Notification::LEVEL_INFO,
                category: 'Tiket helpdesk',
                idempotencyKey: "portal:ticket-created:{$ticket->id}:unit:{$recipientId}",
            );
        }

        return $ticket->load(['category', 'serviceUnit', 'attachments']);
    }

    public function createFromEscalation(EscalationTicketRequested $event): Ticket
    {
        $lainnyaId = TicketCategory::query()->where('slug', 'lainnya')->value('id');
        $ticketNumber = $this->generateTicketNumber();
        $now = now();

        $student = User::query()->find($event->student_id);
        $requesterProdi = 'Lainnya';
        if ($student !== null) {
            $profile = $this->audience->extractUserProfile(
                $student->role,
                $student->nim_nip,
                is_string($student->getAttribute('prodi')) ? $student->getAttribute('prodi') : null,
            );
            $requesterProdi = $profile['prodi'] ?? 'Lainnya';
        }

        $ticket = Ticket::query()->create([
            'ticket_number' => $ticketNumber,
            'student_id' => $event->student_id,
            'source_module' => 'advisor',
            'category_id' => $lainnyaId,
            'service_unit_id' => null,
            'service_type' => Ticket::SERVICE_TYPE_BANTUAN,
            'requester_prodi' => $requesterProdi,
            'topic' => $event->topic,
            'description' => $event->description,
            'status' => Ticket::STATUS_DIAJUKAN,
            'sla_due_at' => $this->router->calculateSlaDeadline($now, 3, $this->upcomingHolidayDates($now)),
        ]);

        TicketHistory::query()->create([
            'ticket_id' => $ticket->id,
            'actor_user_id' => $event->student_id,
            'action' => 'created',
            'status' => Ticket::STATUS_DIAJUKAN,
            'reason' => 'Eskalasi dari modul Advisor, masuk antrean triase admin',
            'occurred_at' => $now,
        ]);

        foreach ($this->resolveUnitRecipientIds(null) as $recipientId) {
            if ($recipientId === (int) $event->student_id) {
                continue;
            }

            $this->notifications->create(
                userId: $recipientId,
                sourceModule: 'portal',
                title: "Eskalasi tiket {$ticketNumber}",
                message: "{$ticket->topic}. Masuk antrean triase admin.",
                url: route('portal.tickets.show', $ticket),
                level: Notification::LEVEL_INFO,
                category: 'Tiket helpdesk',
                idempotencyKey: "portal:ticket-escalated:{$ticket->id}:unit:{$recipientId}",
            );
        }

        return $ticket;
    }

    /** @return list<int> */
    public function staffUnitIds(User $user): array
    {
        return ServiceUnitMember::query()
            ->where('user_id', $user->id)
            ->pluck('service_unit_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function canAccessUnitQueue(User $user): bool
    {
        return $user->hasRole(Role::ADMIN_PORTAL) || $this->staffUnitIds($user) !== [];
    }

    public function canView(User $user, Ticket $ticket): bool
    {
        if ($ticket->student_id === $user->id) {
            return true;
        }

        return $this->canHandle($user, $ticket);
    }

    public function canHandle(User $user, Ticket $ticket): bool
    {
        if ($user->hasRole(Role::ADMIN_PORTAL)) {
            return true;
        }

        return $ticket->service_unit_id !== null
            && in_array($ticket->service_unit_id, $this->staffUnitIds($user), true);
    }

    /**
     * @param  list<UploadedFile>  $attachments
     */
    public function addComment(User $actor, Ticket $ticket, string $body, array $attachments = []): TicketComment
    {
        $trimmed = trim($body);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Komentar tidak boleh kosong.');
        }

        if (count($attachments) > self::MAX_COMMENT_ATTACHMENTS) {
            throw new InvalidArgumentException('Maksimal 2 berkas lampiran per komentar.');
        }

        foreach ($attachments as $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            $mime = strtolower((string) $file->getClientMimeType());
            $validExt = in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true);
            $validMime = in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true);

            if (! $validExt && ! $validMime) {
                throw new InvalidArgumentException('Lampiran komentar harus berformat PDF, JPG, atau PNG.');
            }

            if ((int) ($file->getSize() ?? 0) > self::MAX_COMMENT_ATTACHMENT_BYTES) {
                throw new InvalidArgumentException('Ukuran setiap lampiran komentar maksimal 5 MB.');
            }
        }

        if (! $this->canView($actor, $ticket)) {
            throw new InvalidArgumentException('Anda tidak berwenang mengomentari tiket ini.');
        }

        $isStaff = $actor->id !== $ticket->student_id && $this->canHandle($actor, $ticket);

        $comment = DB::transaction(function () use ($actor, $ticket, $trimmed, $isStaff, $attachments): TicketComment {
            if ($isStaff && $ticket->first_responded_at === null) {
                $ticket->update(['first_responded_at' => now()]);
            }

            $comment = TicketComment::query()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $actor->id,
                'body' => $trimmed,
                'is_staff' => $isStaff,
            ]);

            foreach ($attachments as $file) {
                $path = $file->store("portal/tickets/{$ticket->id}/comments", 'local');
                TicketAttachment::query()->create([
                    'ticket_id' => $ticket->id,
                    'comment_id' => $comment->id,
                    'uploaded_by' => $actor->id,
                    'disk' => 'local',
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                    'size_bytes' => (int) ($file->getSize() ?? 0),
                ]);
            }

            return $comment;
        });

        $recipientIds = $isStaff
            ? [$ticket->student_id]
            : $this->resolveUnitRecipientIds($ticket->service_unit_id);

        $code = $ticket->ticket_number ?? "#{$ticket->id}";

        foreach ($recipientIds as $recipientId) {
            if ((int) $recipientId === $actor->id) {
                continue;
            }

            $this->notifications->create(
                userId: (int) $recipientId,
                sourceModule: 'portal',
                title: "Komentar baru di tiket {$code}",
                message: "{$actor->name}: \"".mb_strimwidth($trimmed, 0, 80, '...').'"',
                url: route('portal.tickets.show', $ticket),
                level: Notification::LEVEL_INFO,
                category: 'Tiket helpdesk',
                idempotencyKey: "portal:ticket-comment:{$comment->id}:user:{$recipientId}",
            );
        }

        return $comment;
    }

    public function transitionStatus(User $staff, Ticket $ticket, string $nextStatus): Ticket
    {
        if (! $this->canHandle($staff, $ticket)) {
            throw new InvalidArgumentException('Anda tidak berwenang mengubah status tiket ini.');
        }

        if (! $this->statePolicy->canTransition($ticket->status, $nextStatus)) {
            throw new InvalidArgumentException("Perubahan status dari {$ticket->status} ke {$nextStatus} tidak diizinkan.");
        }

        $oldStatus = $ticket->status;
        $now = now();

        DB::transaction(function () use ($staff, $ticket, $oldStatus, $nextStatus, $now): void {
            $updates = ['status' => $nextStatus];

            if ($ticket->first_responded_at === null) {
                $updates['first_responded_at'] = $now;
            }

            if ($nextStatus === Ticket::STATUS_SELESAI) {
                $updates['resolved_at'] = $now;
                $updates['reopened_until'] = $now->copy()->addDays(TicketStatePolicy::REOPEN_WINDOW_DAYS);
            }

            $ticket->update($updates);

            TicketHistory::query()->create([
                'ticket_id' => $ticket->id,
                'actor_user_id' => $staff->id,
                'action' => 'status_changed',
                'status' => $nextStatus,
                'reason' => "Status menjadi {$nextStatus} oleh {$staff->name}",
                'occurred_at' => $now,
            ]);

            $this->audit->record(
                $staff->id,
                'ticket.status_changed',
                'ticket',
                $ticket->id,
                ['status' => $oldStatus],
                ['status' => $nextStatus],
            );
        });

        $code = $ticket->ticket_number ?? "#{$ticket->id}";
        $msg = $nextStatus === Ticket::STATUS_SELESAI
            ? 'Tiket selesai. Silakan beri rating penanganan, atau buka kembali dalam 7 hari bila masih bermasalah.'
            : "{$ticket->topic} sedang diproses oleh petugas unit.";

        $this->notifications->create(
            userId: $ticket->student_id,
            sourceModule: 'portal',
            title: "Tiket {$code}: {$nextStatus}",
            message: $msg,
            url: route('portal.tickets.show', $ticket),
            level: Notification::LEVEL_INFO,
            category: 'Tiket helpdesk',
            idempotencyKey: "portal:ticket-status:{$ticket->id}:{$nextStatus}:{$now->timestamp}",
        );

        return $ticket->fresh();
    }

    public function moveUnit(User $staff, Ticket $ticket, int $targetUnitId, string $reason): Ticket
    {
        if (! $this->canHandle($staff, $ticket)) {
            throw new InvalidArgumentException('Anda tidak berwenang memindahkan tiket ini.');
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException('Alasan pemindahan unit wajib diisi.');
        }

        $targetUnit = ServiceUnit::query()->findOrFail($targetUnitId);
        $oldUnitId = $ticket->service_unit_id;
        $oldUnitName = $oldUnitId ? (ServiceUnit::query()->where('id', $oldUnitId)->value('name') ?? 'Unit lama') : 'Triase admin';
        $now = now();

        DB::transaction(function () use ($staff, $ticket, $targetUnit, $oldUnitId, $oldUnitName, $trimmedReason, $now): void {
            $ticket->update(['service_unit_id' => $targetUnit->id]);

            TicketHistory::query()->create([
                'ticket_id' => $ticket->id,
                'actor_user_id' => $staff->id,
                'action' => 'unit_moved',
                'status' => $ticket->status,
                'from_unit_id' => $oldUnitId,
                'to_unit_id' => $targetUnit->id,
                'reason' => "Dipindahkan dari {$oldUnitName} ke {$targetUnit->name}: {$trimmedReason}",
                'occurred_at' => $now,
            ]);

            $this->audit->record(
                $staff->id,
                'ticket.unit_moved',
                'ticket',
                $ticket->id,
                ['service_unit_id' => $oldUnitId],
                ['service_unit_id' => $targetUnit->id, 'reason' => $trimmedReason],
            );
        });

        $code = $ticket->ticket_number ?? "#{$ticket->id}";
        $this->notifications->create(
            userId: $ticket->student_id,
            sourceModule: 'portal',
            title: "Tiket {$code} dipindahkan",
            message: "Kini ditangani {$targetUnit->name}. Alasan: {$trimmedReason}",
            url: route('portal.tickets.show', $ticket),
            level: Notification::LEVEL_INFO,
            category: 'Tiket helpdesk',
            idempotencyKey: "portal:ticket-moved:{$ticket->id}:to:{$targetUnit->id}:{$now->timestamp}",
        );

        foreach ($this->resolveUnitRecipientIds($targetUnit->id) as $recipientId) {
            if ($recipientId === $staff->id || $recipientId === $ticket->student_id) {
                continue;
            }

            $this->notifications->create(
                userId: $recipientId,
                sourceModule: 'portal',
                title: "Tiket {$code} dipindahkan ke {$targetUnit->name}",
                message: "{$ticket->topic}. Alasan: {$trimmedReason}",
                url: route('portal.tickets.show', $ticket),
                level: Notification::LEVEL_INFO,
                category: 'Tiket helpdesk',
                idempotencyKey: "portal:ticket-moved:{$ticket->id}:to:{$targetUnit->id}:{$now->timestamp}:unit:{$recipientId}",
            );
        }

        return $ticket->fresh();
    }

    public function assignFromTriage(User $admin, Ticket $ticket, int $targetUnitId, ?int $categoryId = null): Ticket
    {
        if (! $admin->hasRole(Role::ADMIN_PORTAL)) {
            throw new InvalidArgumentException('Hanya Admin Portal yang dapat melakukan triase tiket.');
        }

        $targetUnit = ServiceUnit::query()->findOrFail($targetUnitId);
        $targetCategory = $categoryId !== null ? TicketCategory::query()->findOrFail($categoryId) : null;
        $oldCategoryId = $ticket->category_id;

        DB::transaction(function () use ($admin, $ticket, $targetUnit, $targetCategory, $oldCategoryId): void {
            $updates = ['service_unit_id' => $targetUnit->id];
            if ($targetCategory !== null) {
                $updates['category_id'] = $targetCategory->id;
            }

            $ticket->update($updates);

            TicketHistory::query()->create([
                'ticket_id' => $ticket->id,
                'actor_user_id' => $admin->id,
                'action' => 'triaged',
                'status' => $ticket->status,
                'to_unit_id' => $targetUnit->id,
                'reason' => "Diteruskan admin ke {$targetUnit->name}",
                'occurred_at' => now(),
            ]);

            $this->audit->record(
                $admin->id,
                'ticket.triaged',
                'ticket',
                $ticket->id,
                ['service_unit_id' => null, 'category_id' => $oldCategoryId],
                ['service_unit_id' => $targetUnit->id, 'category_id' => $targetCategory?->id ?? $oldCategoryId],
            );
        });

        $code = $ticket->ticket_number ?? "#{$ticket->id}";
        $this->notifications->create(
            userId: $ticket->student_id,
            sourceModule: 'portal',
            title: "Tiket {$code} diteruskan",
            message: "Tiket Anda diteruskan ke {$targetUnit->name}.",
            url: route('portal.tickets.show', $ticket),
            level: Notification::LEVEL_INFO,
            category: 'Tiket helpdesk',
            idempotencyKey: "portal:ticket-triaged:{$ticket->id}:{$targetUnit->id}",
        );

        foreach ($this->resolveUnitRecipientIds($targetUnit->id) as $recipientId) {
            if ($recipientId === $admin->id || $recipientId === $ticket->student_id) {
                continue;
            }

            $this->notifications->create(
                userId: $recipientId,
                sourceModule: 'portal',
                title: "Tiket triase masuk: {$code}",
                message: "{$ticket->topic} diteruskan oleh admin ke {$targetUnit->name}.",
                url: route('portal.tickets.show', $ticket),
                level: Notification::LEVEL_INFO,
                category: 'Tiket helpdesk',
                idempotencyKey: "portal:ticket-triaged:{$ticket->id}:{$targetUnit->id}:unit:{$recipientId}",
            );
        }

        return $ticket->fresh();
    }

    public function reopenTicket(User $requester, Ticket $ticket, string $reason): Ticket
    {
        if ($ticket->student_id !== $requester->id) {
            throw new InvalidArgumentException('Hanya pengaju yang dapat membuka kembali tiket ini.');
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException('Alasan pembukaan kembali tiket wajib diisi.');
        }

        if (! $this->statePolicy->canReopen($ticket->status, $ticket->resolved_at)) {
            throw new InvalidArgumentException('Tiket hanya dapat dibuka kembali maksimal 7 hari setelah selesai.');
        }

        $now = now();
        $slaDays = $this->resolveSlaDaysForTicket($ticket);
        $newSlaDueAt = $this->router->calculateSlaDeadline($now, $slaDays, $this->upcomingHolidayDates($now));

        DB::transaction(function () use ($requester, $ticket, $trimmedReason, $now, $newSlaDueAt): void {
            $ticket->update([
                'status' => Ticket::STATUS_DIPROSES,
                'resolved_at' => null,
                'reopened_until' => null,
                'sla_due_at' => $newSlaDueAt,
                'sla_breached_at' => null,
            ]);

            TicketComment::query()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $requester->id,
                'body' => $trimmedReason,
                'is_staff' => false,
            ]);

            TicketHistory::query()->create([
                'ticket_id' => $ticket->id,
                'actor_user_id' => $requester->id,
                'action' => 'reopened',
                'status' => Ticket::STATUS_DIPROSES,
                'reason' => "Dibuka kembali oleh pengaju: {$trimmedReason}",
                'occurred_at' => $now,
            ]);

            $this->audit->record(
                $requester->id,
                'ticket.reopened',
                'ticket',
                $ticket->id,
                ['status' => Ticket::STATUS_SELESAI],
                ['status' => Ticket::STATUS_DIPROSES, 'reason' => $trimmedReason],
            );
        });

        $code = $ticket->ticket_number ?? "#{$ticket->id}";
        foreach ($this->resolveUnitRecipientIds($ticket->service_unit_id) as $recipientId) {
            if ($recipientId === $requester->id) {
                continue;
            }

            $this->notifications->create(
                userId: $recipientId,
                sourceModule: 'portal',
                title: "Tiket {$code} dibuka kembali",
                message: "{$requester->name}: \"".mb_strimwidth($trimmedReason, 0, 80, '...').'"',
                url: route('portal.tickets.show', $ticket),
                level: Notification::LEVEL_INFO,
                category: 'Tiket helpdesk',
                idempotencyKey: "portal:ticket-reopened:{$ticket->id}:{$now->timestamp}:unit:{$recipientId}",
            );
        }

        return $ticket->fresh();
    }

    public function rateTicket(User $requester, Ticket $ticket, int $score, ?string $comment = null): Rating
    {
        if ($ticket->student_id !== $requester->id) {
            throw new InvalidArgumentException('Hanya pengaju yang dapat memberi rating tiket ini.');
        }

        if ($score < 1 || $score > 5) {
            throw new InvalidArgumentException('Nilai rating harus antara 1 sampai 5.');
        }

        $alreadyRated = Rating::query()->where('ticket_id', $ticket->id)->exists();
        if (! $this->statePolicy->canRate($ticket->status, $alreadyRated)) {
            throw new InvalidArgumentException('Rating hanya dapat diberikan sekali setelah tiket selesai.');
        }

        return DB::transaction(function () use ($requester, $ticket, $score, $comment): Rating {
            $rating = Rating::query()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $requester->id,
                'score' => $score,
                'comment' => $comment !== null && trim($comment) !== '' ? trim($comment) : null,
            ]);

            TicketHistory::query()->create([
                'ticket_id' => $ticket->id,
                'actor_user_id' => $requester->id,
                'action' => 'rated',
                'status' => $ticket->status,
                'reason' => "Pengaju memberi rating {$score}/5",
                'occurred_at' => now(),
            ]);

            return $rating;
        });
    }

    public function checkAndMarkSlaBreaches(?CarbonInterface $now = null): int
    {
        $ref = $now ?? now();

        $overdue = Ticket::query()
            ->with('serviceUnit')
            ->where('status', '!=', Ticket::STATUS_SELESAI)
            ->whereNotNull('sla_due_at')
            ->where('sla_due_at', '<', $ref)
            ->whereNull('sla_breached_at')
            ->get();

        $count = 0;

        foreach ($overdue as $ticket) {
            $ticket->update(['sla_breached_at' => $ref]);

            TicketHistory::query()->create([
                'ticket_id' => $ticket->id,
                'actor_user_id' => null,
                'action' => 'sla_breached',
                'status' => $ticket->status,
                'reason' => 'Ditandai Lewat SLA',
                'occurred_at' => $ref,
            ]);

            $recipientIds = $this->resolveUnitRecipientIds($ticket->service_unit_id);
            $code = $ticket->ticket_number ?? "#{$ticket->id}";
            $unitName = $ticket->serviceUnit?->name ?? 'Triase admin';

            foreach ($recipientIds as $recipientId) {
                $this->notifications->create(
                    userId: $recipientId,
                    sourceModule: 'portal',
                    title: "Tiket lewat SLA: {$code}",
                    message: "{$ticket->topic} ({$unitName}) melewati target waktu penyelesaian.",
                    url: route('portal.tickets.show', $ticket),
                    level: Notification::LEVEL_PENTING,
                    category: 'Tiket helpdesk',
                    idempotencyKey: "portal:ticket-sla-breached:{$ticket->id}:user:{$recipientId}",
                );
            }

            $count++;
        }

        return $count;
    }

    public function countFor(int $studentId): int
    {
        return Ticket::query()->where('student_id', $studentId)->count();
    }

    public function activeCountFor(int $studentId): int
    {
        return Ticket::query()
            ->where('student_id', $studentId)
            ->where('status', '!=', Ticket::STATUS_SELESAI)
            ->count();
    }

    /**
     * @param  array{search?: ?string, category_id?: ?int, status?: ?string, service_type?: ?string}  $filters
     * @return Collection<int, Ticket>
     */
    public function listForRequester(int $userId, string $tab = 'aktif', array $filters = []): Collection
    {
        $query = Ticket::query()
            ->with(['category', 'serviceUnit', 'rating'])
            ->where('student_id', $userId);

        if ($tab === 'selesai') {
            $query->where('status', Ticket::STATUS_SELESAI);
        } elseif ($tab !== 'semua') {
            $query->where('status', '!=', Ticket::STATUS_SELESAI);
        }

        $this->applyTicketFilters($query, $filters);

        return $query->latest('updated_at')->latest('id')->get();
    }

    /**
     * @param  array{search?: ?string, category_id?: ?int, status?: ?string, service_unit_id?: ?int, service_type?: ?string, sla_breached?: ?bool, include_resolved?: ?bool}  $filters
     * @return Collection<int, Ticket>
     */
    public function listQueueForStaff(User $staff, array $filters = []): Collection
    {
        $query = Ticket::query()
            ->with(['category', 'serviceUnit'])
            ->orderByRaw('CASE WHEN sla_breached_at IS NOT NULL THEN 0 ELSE 1 END ASC')
            ->orderBy('created_at');

        $statusFilter = $filters['status'] ?? null;
        $includeResolved = (bool) ($filters['include_resolved'] ?? false);
        if ($statusFilter === null && ! $includeResolved) {
            $query->where('status', '!=', Ticket::STATUS_SELESAI);
        }

        if (! $staff->hasRole(Role::ADMIN_PORTAL)) {
            $unitIds = $this->staffUnitIds($staff);
            if ($unitIds === []) {
                return collect();
            }
            $query->whereIn('service_unit_id', $unitIds);
        } else {
            $query->whereNotNull('service_unit_id');
        }

        $this->applyTicketFilters($query, $filters);

        return $query->get();
    }

    /**
     * Alias dari listQueueForStaff dengan dukungan filter opsional.
     *
     * @param  array{search?: ?string, category_id?: ?int, status?: ?string, service_unit_id?: ?int, service_type?: ?string, sla_breached?: ?bool, include_resolved?: ?bool}  $filters
     * @return Collection<int, Ticket>
     */
    public function listForStaff(User $staff, array $filters = []): Collection
    {
        return $this->listQueueForStaff($staff, $filters);
    }

    /** @return Collection<int, Ticket> */
    public function listTriage(): Collection
    {
        return Ticket::query()
            ->with('category')
            ->whereNull('service_unit_id')
            ->where('status', '!=', Ticket::STATUS_SELESAI)
            ->orderBy('created_at')
            ->get();
    }

    private function resolveSlaDaysForTicket(Ticket $ticket): int
    {
        $category = TicketCategory::query()
            ->with(['routingRules' => fn ($q) => $q->where('is_active', true)])
            ->find($ticket->category_id);

        if ($category === null) {
            return 3;
        }

        $resolved = $this->router->resolve(
            $category->only(['redirect_url', 'redirect_label', 'route_by_prodi']),
            $category->routingRules->map(fn ($r) => $r->only(['service_unit_id', 'prodi', 'sla_business_days', 'sla_hours', 'is_active']))->all(),
            $ticket->requester_prodi,
        );

        return max(1, (int) $resolved['sla_business_days']);
    }

    /**
     * @param  Builder<Ticket>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyTicketFilters($query, array $filters): void
    {
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(function ($q) use ($needle): void {
                $q->whereRaw('LOWER(COALESCE(ticket_number, \'\')) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(topic) LIKE ?', [$needle]);
            });
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        if (! empty($filters['service_unit_id'])) {
            $query->where('service_unit_id', (int) $filters['service_unit_id']);
        }

        if (! empty($filters['service_type'])) {
            $query->where('service_type', (string) $filters['service_type']);
        }

        if (! empty($filters['sla_breached'])) {
            $query->whereNotNull('sla_breached_at');
        }
    }
}
