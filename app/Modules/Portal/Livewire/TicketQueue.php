<?php

namespace App\Modules\Portal\Livewire;

use App\Core\Models\User;
use App\Modules\Portal\Services\TicketService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Antrean tiket petugas unit (SCR-08): tiket yang melewati SLA ditempatkan di paling atas,
 * diikuti tiket terlama yang menunggu.
 */
#[Layout('layouts.app')]
#[Title('Antrean tiket')]
class TicketQueue extends Component
{
    public function mount(TicketService $tickets): void
    {
        abort_unless($tickets->canAccessUnitQueue(auth()->user()), 403);
    }

    public function render(TicketService $tickets): View
    {
        $queue = $tickets->listQueueForStaff(auth()->user());
        $requesterIds = $queue->pluck('student_id')->unique()->all();
        $requesterNames = User::query()->whereIn('id', $requesterIds)->pluck('name', 'id')->all();

        return view('portal::livewire.ticket-queue', [
            'tickets' => $queue,
            'lateCount' => $queue->whereNotNull('sla_breached_at')->count(),
            'requesterNames' => $requesterNames,
        ]);
    }
}
