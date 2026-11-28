<?php

namespace App\Modules\Portal\Services;

use App\Core\Contracts\Events\EscalationTicketRequested;
use App\Modules\Portal\Models\Ticket;

class TicketService
{
    public function createFromEscalation(EscalationTicketRequested $event): Ticket
    {
        return Ticket::query()->create([
            'student_id' => $event->student_id,
            'source_module' => 'advisor',
            'topic' => $event->topic,
            'description' => $event->description,
            'status' => Ticket::STATUS_DIAJUKAN,
        ]);
    }

    public function countFor(int $studentId): int
    {
        return Ticket::query()->where('student_id', $studentId)->count();
    }
}
