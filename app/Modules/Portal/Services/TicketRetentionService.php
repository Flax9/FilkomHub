<?php

namespace App\Modules\Portal\Services;

use App\Modules\Portal\Models\Ticket;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Retensi data tiket & lampiran melebihi 2 tahun secara otomatis (POR-NF-15).
 */
class TicketRetentionService
{
    public const RETENTION_YEARS = 2;

    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Menghapus tiket yang melampaui masa retensi beserta lampiran fisiknya di storage,
     * serta mencatat ringkasan agregat ke audit log (tanpa PII pelapor).
     *
     * @return array{deleted_tickets: int, deleted_attachments: int, cutoff: string}
     */
    public function pruneExpired(?CarbonInterface $now = null): array
    {
        $cutoff = ($now ? $now->copy() : now())->subYears(self::RETENTION_YEARS);

        $expiredTickets = Ticket::query()
            ->with('attachments')
            ->where(function ($query) use ($cutoff): void {
                $query->where('resolved_at', '<', $cutoff)
                    ->orWhere(function ($sub) use ($cutoff): void {
                        $sub->whereNull('resolved_at')
                            ->where('updated_at', '<', $cutoff);
                    });
            })
            ->get();

        $deletedTickets = 0;
        $deletedAttachments = 0;
        $filesToDelete = [];

        DB::transaction(function () use ($expiredTickets, &$deletedTickets, &$deletedAttachments, &$filesToDelete): void {
            foreach ($expiredTickets as $ticket) {
                foreach ($ticket->attachments as $attachment) {
                    $filesToDelete[] = [
                        'disk' => $attachment->disk ?: 'local',
                        'path' => $attachment->path,
                    ];
                    $deletedAttachments++;
                }

                $ticket->delete();
                $deletedTickets++;
            }
        });

        foreach ($filesToDelete as $file) {
            if ($file['path'] !== '' && Storage::disk($file['disk'])->exists($file['path'])) {
                Storage::disk($file['disk'])->delete($file['path']);
            }
        }

        if ($deletedTickets > 0 || $deletedAttachments > 0) {
            $this->audit->record(
                actorId: null,
                action: 'ticket_retention_pruned',
                objectType: 'ticket_retention',
                objectId: $cutoff->toDateString(),
                oldValues: null,
                newValues: [
                    'cutoff' => $cutoff->toIso8601String(),
                    'deleted_tickets' => $deletedTickets,
                    'deleted_attachments' => $deletedAttachments,
                ],
            );
        }

        return [
            'deleted_tickets' => $deletedTickets,
            'deleted_attachments' => $deletedAttachments,
            'cutoff' => $cutoff->toIso8601String(),
        ];
    }
}
