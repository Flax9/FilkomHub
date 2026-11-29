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
use Livewire\Component;

/**
 * Triase tiket Admin Portal (SCR-09): meneruskan tiket kategori Lainnya atau hasil eskalasi
 * yang belum memiliki unit penanganan.
 */
#[Layout('layouts.app')]
#[Title('Triase tiket')]
class TicketTriage extends Component
{
    /** @var array<int, string> */
    public array $selectedUnit = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->hasRole(Role::ADMIN_PORTAL), 403);
    }

    public function assign(int $ticketId, TicketService $tickets): void
    {
        abort_unless(auth()->user()->hasRole(Role::ADMIN_PORTAL), 403);

        $unitId = (int) ($this->selectedUnit[$ticketId] ?? 0);
        if ($unitId <= 0) {
            $this->addError("selectedUnit.{$ticketId}", 'Pilih unit tujuan terlebih dahulu.');

            return;
        }

        $ticket = Ticket::query()->findOrFail($ticketId);
        $tickets->assignFromTriage(auth()->user(), $ticket, $unitId);
        unset($this->selectedUnit[$ticketId]);

        $this->dispatch('toast', message: 'Tiket diteruskan ke unit layanan.');
    }

    public function render(TicketService $tickets): View
    {
        $list = $tickets->listTriage();
        $requesterNames = User::query()
            ->whereIn('id', $list->pluck('student_id')->unique()->all())
            ->pluck('name', 'id')
            ->all();

        return view('portal::livewire.ticket-triage', [
            'tickets' => $list,
            'units' => ServiceUnit::query()->where('is_active', true)->orderBy('code')->get(),
            'requesterNames' => $requesterNames,
        ]);
    }
}
