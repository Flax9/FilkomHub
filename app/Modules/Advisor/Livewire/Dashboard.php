<?php

namespace App\Modules\Advisor\Livewire;

use App\Core\Models\Role;
use App\Modules\Advisor\Services\EscalationService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Placeholder dasbor Advisor. Tombol uji eskalasi membuktikan kontrak ADV -> POR.
 */
#[Layout('layouts.app')]
#[Title('Dasbor studi')]
class Dashboard extends Component
{
    public function sendTestEscalation(EscalationService $escalations): void
    {
        abort_unless(auth()->user()->hasRole(Role::MAHASISWA), 403);

        $escalations->escalateToHelpdesk(
            (int) auth()->id(),
            'Uji eskalasi fondasi',
            'Tiket uji dari modul Advisor untuk memeriksa event EscalationTicketRequested.',
        );

        $this->dispatch('toast', message: 'Eskalasi uji dikirim ke Portal');
    }

    public function render(): View
    {
        return view('advisor::livewire.dashboard', [
            'isStudent' => auth()->user()->hasRole(Role::MAHASISWA),
        ]);
    }
}
