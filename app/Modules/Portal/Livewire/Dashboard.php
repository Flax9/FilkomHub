<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Portal\Services\NotificationService;
use App\Modules\Portal\Services\TicketService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Placeholder beranda Portal: memperlihatkan notifikasi yang masuk lewat event
 * NotificationRequested, sebagai bukti routing dan listener berjalan.
 */
#[Layout('layouts.app')]
#[Title('Beranda')]
class Dashboard extends Component
{
    public function render(): View
    {
        $userId = (int) auth()->id();

        return view('portal::livewire.dashboard', [
            'notifications' => app(NotificationService::class)->latestFor($userId),
            'ticketCount' => app(TicketService::class)->countFor($userId),
        ]);
    }
}
