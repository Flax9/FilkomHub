<?php

namespace App\Modules\Portal\Console\Commands;

use App\Modules\Portal\Services\TicketService;
use Illuminate\Console\Command;

/**
 * Menandai tiket yang melewati target SLA dan mengirim notifikasi ke koordinator unit (POR-F-27).
 */
class CheckTicketSlaCommand extends Command
{
    protected $signature = 'portal:check-ticket-sla';

    protected $description = 'Periksa tiket helpdesk yang melewati batas SLA dan beri notifikasi koordinator unit.';

    public function handle(TicketService $tickets): int
    {
        $marked = $tickets->checkAndMarkSlaBreaches();
        $this->info("Tiket lewat SLA ditandai: {$marked}");

        return self::SUCCESS;
    }
}
