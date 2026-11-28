<?php

namespace App\Modules\Advisor\Livewire;

use App\Modules\Advisor\Services\SupervisionService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Daftar mahasiswa bimbingan Dosen PA (ADV-UC-06, SCR-23). */
#[Layout('layouts.app')]
#[Title('Mahasiswa bimbingan')]
class SupervisionList extends Component
{
    public function render(SupervisionService $supervision): View
    {
        return view('advisor::livewire.supervision-list', [
            'rows' => $supervision->studentsOf((int) auth()->id()),
        ]);
    }
}
