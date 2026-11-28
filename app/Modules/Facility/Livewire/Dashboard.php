<?php

namespace App\Modules\Facility\Livewire;

use App\Core\Contracts\Events\NotificationRequested;
use App\Modules\Facility\Services\RoomService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Placeholder dasbor Facility: daftar ruang (schema facility) dan jadwal kuliah dari
 * AcademicSystem, untuk membuktikan routing, schema, dan adapter berjalan.
 */
#[Layout('layouts.app')]
#[Title('Ruang')]
class Dashboard extends Component
{
    /** Uji kontrak FAC -> POR: kirim notifikasi ke diri sendiri lewat event. */
    public function sendTestNotification(): void
    {
        NotificationRequested::dispatch(
            (int) auth()->id(),
            'facility',
            'Uji notifikasi dari Facility',
            'Event NotificationRequested diterima Portal.',
            route('facility.dashboard'),
        );

        $this->dispatch('toast', message: 'Notifikasi uji dikirim ke Portal');
    }

    public function render(): View
    {
        $rooms = app(RoomService::class);

        return view('facility::livewire.dashboard', [
            'rooms' => $rooms->activeRooms(),
            'schedules' => $rooms->classSchedules(now()),
        ]);
    }
}
