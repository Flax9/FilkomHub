<?php

namespace App\Modules\Portal\Console\Commands;

use App\Modules\Portal\Services\TicketRetentionService;
use Illuminate\Console\Command;

/**
 * Menghapus tiket dan lampiran yang melampaui masa retensi 2 tahun (POR-NF-15).
 */
class PruneExpiredTicketsCommand extends Command
{
    protected $signature = 'portal:prune-expired-tickets';

    protected $description = 'Hapus tiket helpdesk beserta lampiran yang melampaui masa retensi 2 tahun.';

    public function handle(TicketRetentionService $retention): int
    {
        $result = $retention->pruneExpired();
        $this->info(
            "Retensi tiket selesai: {$result['deleted_tickets']} tiket dan {$result['deleted_attachments']} lampiran dihapus (batas {$result['cutoff']})."
        );

        return self::SUCCESS;
    }
}
