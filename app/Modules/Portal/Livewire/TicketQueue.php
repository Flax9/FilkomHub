<?php

namespace App\Modules\Portal\Livewire;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\Ticket;
use App\Modules\Portal\Services\TicketService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Antrean tiket petugas unit (SCR-08): tiket yang melewati SLA ditempatkan di paling atas,
 * diikuti tiket terlama yang menunggu, dengan filter pencarian, unit, jenis layanan, dan SLA.
 */
#[Layout('layouts.app')]
#[Title('Antrean tiket')]
class TicketQueue extends Component
{
    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'unit')]
    public string $serviceUnitFilter = '';

    #[Url(as: 'jenis')]
    public string $serviceTypeFilter = '';

    #[Url(as: 'sla')]
    public string $slaFilter = '';

    public function mount(TicketService $tickets): void
    {
        abort_unless($tickets->canAccessUnitQueue(auth()->user()), 403);
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'serviceUnitFilter', 'serviceTypeFilter', 'slaFilter']);
    }

    public function render(TicketService $tickets): View
    {
        $user = auth()->user();
        $isAdmin = $user->hasRole(Role::ADMIN_PORTAL);

        $filters = [
            'search' => $this->search !== '' ? $this->search : null,
            'service_unit_id' => ($isAdmin && $this->serviceUnitFilter !== '' && is_numeric($this->serviceUnitFilter))
                ? (int) $this->serviceUnitFilter
                : null,
            'service_type' => $this->serviceTypeFilter !== '' ? $this->serviceTypeFilter : null,
            'sla_breached' => $this->slaFilter === 'breached' ? true : null,
        ];

        $queue = $tickets->listQueueForStaff($user, $filters);

        if ($this->slaFilter === 'approaching') {
            $now = now();
            $threshold = $now->copy()->addHours(24);
            $queue = $queue->filter(static fn (Ticket $ticket): bool => $ticket->sla_breached_at === null
                && $ticket->sla_due_at !== null
                && $ticket->sla_due_at->greaterThanOrEqualTo($now)
                && $ticket->sla_due_at->lessThanOrEqualTo($threshold))->values();
        }

        $requesterIds = $queue->pluck('student_id')->unique()->all();
        $requesterNames = User::query()->whereIn('id', $requesterIds)->pluck('name', 'id')->all();

        $units = $isAdmin
            ? ServiceUnit::query()->where('is_active', true)->orderBy('code')->get()
            : collect();

        return view('portal::livewire.ticket-queue', [
            'tickets' => $queue,
            'lateCount' => $queue->whereNotNull('sla_breached_at')->count(),
            'requesterNames' => $requesterNames,
            'isAdmin' => $isAdmin,
            'units' => $units,
            'serviceTypes' => Ticket::SERVICE_TYPES,
            'hasActiveFilters' => $this->search !== '' || ($isAdmin && $this->serviceUnitFilter !== '') || $this->serviceTypeFilter !== '' || $this->slaFilter !== '',
        ]);
    }
}
