<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Portal\Models\Ticket;
use App\Modules\Portal\Services\TicketService;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Daftar Tiket Saya (SCR-07): tab Aktif / Selesai, pencarian, filter jenis layanan & status,
 * paginasi, serta penanda SLA dan status rating.
 */
#[Layout('layouts.app')]
#[Title('Tiket saya')]
class TicketList extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'aktif';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'jenis')]
    public string $serviceTypeFilter = '';

    #[Url(as: 'status')]
    public string $statusFilter = '';

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['aktif', 'selesai'], true)) {
            $this->tab = $tab;
            if ($tab === 'selesai') {
                $this->statusFilter = '';
            }
            $this->resetPage();
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedServiceTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'serviceTypeFilter', 'statusFilter']);
        $this->resetPage();
    }

    public function render(TicketService $tickets): View
    {
        $userId = (int) auth()->id();
        $activeCount = $tickets->activeCountFor($userId);
        $doneCount = Ticket::query()
            ->where('student_id', $userId)
            ->where('status', Ticket::STATUS_SELESAI)
            ->count();

        $filters = [
            'search' => $this->search !== '' ? $this->search : null,
            'service_type' => $this->serviceTypeFilter !== '' ? $this->serviceTypeFilter : null,
            'status' => ($this->tab === 'aktif' && in_array($this->statusFilter, [Ticket::STATUS_DIAJUKAN, Ticket::STATUS_DIPROSES], true))
                ? $this->statusFilter
                : null,
        ];

        $filtered = $tickets->listForRequester($userId, $this->tab, $filters);

        $perPage = 10;
        $page = $this->getPage();
        $paginated = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'page'],
        );

        return view('portal::livewire.ticket-list', [
            'tickets' => $paginated,
            'activeCount' => $activeCount,
            'doneCount' => $doneCount,
            'serviceTypes' => Ticket::SERVICE_TYPES,
            'hasActiveFilters' => $this->search !== '' || $this->serviceTypeFilter !== '' || ($this->tab === 'aktif' && $this->statusFilter !== ''),
        ]);
    }
}
