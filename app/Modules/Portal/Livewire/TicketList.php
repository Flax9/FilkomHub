<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Portal\Services\TicketService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Daftar Tiket Saya (SCR-07): tab Aktif / Selesai beserta penanda SLA dan status rating.
 */
#[Layout('layouts.app')]
#[Title('Tiket saya')]
class TicketList extends Component
{
    #[Url]
    public string $tab = 'aktif';

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['aktif', 'selesai'], true)) {
            $this->tab = $tab;
        }
    }

    public function render(TicketService $tickets): View
    {
        $userId = (int) auth()->id();
        $activeList = $tickets->listForRequester($userId, 'aktif');
        $doneList = $tickets->listForRequester($userId, 'selesai');

        return view('portal::livewire.ticket-list', [
            'tickets' => $this->tab === 'selesai' ? $doneList : $activeList,
            'activeCount' => $activeList->count(),
            'doneCount' => $doneList->count(),
        ]);
    }
}
