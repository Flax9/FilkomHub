<?php

namespace App\Modules\Portal\Services;

use App\Core\Contracts\Events\EscalationTicketRequested;
use App\Core\Contracts\FacilityLinks;
use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Domain\AudienceResolver;
use App\Modules\Portal\Domain\TicketRouter;
use App\Modules\Portal\Domain\TicketStatePolicy;
use App\Modules\Portal\Models\Notification;
use App\Modules\Portal\Models\Rating;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\ServiceUnitMember;
use App\Modules\Portal\Models\Ticket;
use App\Modules\Portal\Models\TicketAttachment;
use App\Modules\Portal\Models\TicketCategory;
use App\Modules\Portal\Models\TicketComment;
use App\Modules\Portal\Models\TicketHistory;
use Carbon\CarbonInterface;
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
     * @return array{
     *     redirect_url: ?string,
     *     redirect_label: ?string,
     *     service_unit_id: ?int,
     *     service_unit_name: ?string,
     *     sla_business_days: int,
     *     sla_hours: int,
     *     needs_triage: bool
     * }
     */
    public function previewRouting(int $categoryId, User $requester, ?string $overrideProdi = null, ?string $roomCode = null): array
    {
        $category = TicketCategory::query()
            ->with(['routingRules' => fn ($q) => $q->where('is_active', true)])
            ->find($categoryId);

        if ($category === null) {
            return [
                'redirect_url' => null,
                'redirect_label' => null,
                'service_unit_id' => null,
                'service_unit_name' => null,
                'sla_business_days' => 3,
                'sla_hours' => 72,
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

        $unitName = $resolved['service_unit_id'] !== null
            ? ServiceUnit::query()->where('id', $resolved['service_unit_id'])->value('name')
            : null;

        return [...$resolved, 'service_unit_name' => $unitName];
    }

    /**
     * @param  array{category_id: int, topic: string, description: string, service_type?: ?string, requester_prodi?: ?string}  $data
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
        $slaDueAt = $this->router->calculateSlaDeadline($now, max(1, $routing['sla_business_days']));

        $ticket = DB::transaction(function () use ($requester, $category, $data, $routing, $ticketNumber, $now, $slaDueAt, $attachments, $serviceType, $requesterProdi): Ticket {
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

        return $ticket->load(['category', 'serviceUnit', 'attachments']);
    }

    public function createFromEscalation(EscalationTicketRequested $event): Ticket
    {
        $lainnyaId = TicketCategory::query()->where('slug', 'lainnya')->value('id');
        $ticketNumber = $this->generateTicketNumber();

        $ticket = Ticket::query()->create([
            'ticket_number' => $ticketNumber,
            'student_id' => $event->student_id,
            'source_module' => 'advisor',
            'category_id' => $lainnyaId,
            'service_unit_id' => null,
            'topic' => $event->topic,
            'description' => $event->description,
            'status' => Ticket::STATUS_DIAJUKAN,
            'sla_due_at' => $this->router->calculateSlaDeadline(now(), 3),
        ]);

        TicketHistory::query()->create([
            'ticket_id' => $ticket->id,
            'actor_user_id' => $event->student_id,
            'action' => 'created',
            'status' => Ticket::STATUS_DIAJUKAN,
            'reason' => 'Eskalasi dari modul Advisor, masuk antrean triase admin',
            'occurred_at' => now(),
        ]);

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

    public function addComment(User $actor, Ticket $ticket, string $body): TicketComment
    {
        $trimmed = trim($body);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Komentar tidak boleh kosong.');
        }

        if (! $this->canView($actor, $ticket)) {
            throw new InvalidArgumentException('Anda tidak berwenang mengomentari tiket ini.');
        }

        $isStaff = $actor->id !== $ticket->student_id && $this->canHandle($actor, $ticket);

        $comment = DB::transaction(function () use ($actor, $ticket, $trimmed, $isStaff): TicketComment {
            if ($isStaff && $ticket->first_responded_at === null) {
                $ticket->update(['first_responded_at' => now()]);
            }

            return TicketComment::query()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $actor->id,
                'body' => $trimmed,
                'is_staff' => $isStaff,
            ]);
        });

        $recipientId = $isStaff ? $ticket->student_id : null;
        if ($recipientId === null && $ticket->service_unit_id !== null) {
            $recipientId = ServiceUnitMember::query()
                ->where('service_unit_id', $ticket->service_unit_id)
                ->value('user_id');
        }

        if ($recipientId !== null && (int) $recipientId !== $actor->id) {
            $code = $ticket->ticket_number ?? "#{$ticket->id}";
            $this->notifications->create(
                userId: (int) $recipientId,
                sourceModule: 'portal',
                title: "Komentar baru di tiket {$code}",
                message: "{$actor->name}: \"".mb_strimwidth($trimmed, 0, 80, '...').'"',
                url: route('portal.tickets.show', $ticket),
                level: Notification::LEVEL_INFO,
                category: 'Tiket helpdesk',
                idempotencyKey: "portal:ticket-comment:{$comment->id}",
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

        DB::transaction(function () use ($staff, $ticket, $targetUnit, $oldUnitId, $oldUnitName, $trimmedReason): void {
            $ticket->update(['service_unit_id' => $targetUnit->id]);

            TicketHistory::query()->create([
                'ticket_id' => $ticket->id,
                'actor_user_id' => $staff->id,
                'action' => 'unit_moved',
                'status' => $ticket->status,
                'from_unit_id' => $oldUnitId,
                'to_unit_id' => $targetUnit->id,
                'reason' => "Dipindahkan dari {$oldUnitName} ke {$targetUnit->name}: {$trimmedReason}",
                'occurred_at' => now(),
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
            idempotencyKey: "portal:ticket-moved:{$ticket->id}:to:{$targetUnit->id}:".now()->timestamp,
        );

        return $ticket->fresh();
    }

    public function assignFromTriage(User $admin, Ticket $ticket, int $targetUnitId): Ticket
    {
        if (! $admin->hasRole(Role::ADMIN_PORTAL)) {
            throw new InvalidArgumentException('Hanya Admin Portal yang dapat melakukan triase tiket.');
        }

        $targetUnit = ServiceUnit::query()->findOrFail($targetUnitId);

        DB::transaction(function () use ($admin, $ticket, $targetUnit): void {
            $ticket->update(['service_unit_id' => $targetUnit->id]);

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
                ['service_unit_id' => null],
                ['service_unit_id' => $targetUnit->id],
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

        DB::transaction(function () use ($requester, $ticket, $trimmedReason, $now): void {
            $ticket->update([
                'status' => Ticket::STATUS_DIPROSES,
                'resolved_at' => null,
                'reopened_until' => null,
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

            $recipientIds = [];
            if ($ticket->service_unit_id !== null) {
                $recipientIds = ServiceUnitMember::query()
                    ->where('service_unit_id', $ticket->service_unit_id)
                    ->where('is_coordinator', true)
                    ->pluck('user_id')
                    ->all();

                if ($recipientIds === []) {
                    $recipientIds = ServiceUnitMember::query()
                        ->where('service_unit_id', $ticket->service_unit_id)
                        ->pluck('user_id')
                        ->all();
                }
            }

            if ($recipientIds === []) {
                $recipientIds = User::query()->where('role', Role::ADMIN_PORTAL)->pluck('id')->all();
            }

            $code = $ticket->ticket_number ?? "#{$ticket->id}";
            $unitName = $ticket->serviceUnit?->name ?? 'Triase admin';

            foreach ($recipientIds as $recipientId) {
                $this->notifications->create(
                    userId: (int) $recipientId,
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

    /** @return Collection<int, Ticket> */
    public function listForRequester(int $userId, string $tab = 'aktif'): Collection
    {
        $query = Ticket::query()
            ->with(['category', 'serviceUnit', 'rating'])
            ->where('student_id', $userId);

        if ($tab === 'selesai') {
            $query->where('status', Ticket::STATUS_SELESAI);
        } else {
            $query->where('status', '!=', Ticket::STATUS_SELESAI);
        }

        return $query->latest('updated_at')->latest('id')->get();
    }

    /** @return Collection<int, Ticket> */
    public function listQueueForStaff(User $staff): Collection
    {
        $query = Ticket::query()
            ->with(['category', 'serviceUnit'])
            ->where('status', '!=', Ticket::STATUS_SELESAI)
            ->orderByRaw('CASE WHEN sla_breached_at IS NOT NULL THEN 0 ELSE 1 END ASC')
            ->orderBy('created_at');

        if (! $staff->hasRole(Role::ADMIN_PORTAL)) {
            $unitIds = $this->staffUnitIds($staff);
            if ($unitIds === []) {
                return collect();
            }
            $query->whereIn('service_unit_id', $unitIds);
        } else {
            $query->whereNotNull('service_unit_id');
        }

        return $query->get();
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
}
