<?php

namespace App\Modules\Portal\Listeners;

use App\Core\Contracts\Events\EscalationTicketRequested;
use App\Modules\Portal\Services\TicketService;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Membuat tiket helpdesk di portal.tickets dari eskalasi Advisor.
 */
class CreateEscalationTicket implements ShouldQueue
{
    public bool $afterCommit = true;

    public function __construct(private readonly TicketService $tickets) {}

    public function handle(EscalationTicketRequested $event): void
    {
        $this->tickets->createFromEscalation($event);
    }
}
