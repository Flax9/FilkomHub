<?php

namespace App\Modules\Facility\Livewire;

use App\Core\Models\Role;
use App\Modules\Facility\FacilityAccess;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\RoomAvailabilityService;
use App\Modules\Facility\Services\RoomCatalogService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * SCR-13 Detail ruang: informasi, aturan penggunaan, dan grid ketersediaan per jam.
 * FAC-F-02, FAC-F-08; FAC-AC-01.3, 01.4.
 */
#[Layout('layouts.app')]
class RoomDetail extends Component
{
    public Room $room;

    #[Url]
    public string $date = '';

    public function mount(Room $room): void
    {
        $this->room = $room;
        $this->date = $this->date ?: CarbonImmutable::today()->toDateString();
    }

    public function render(): View
    {
        $catalog = app(RoomCatalogService::class);
        $availability = app(RoomAvailabilityService::class);
        $date = CarbonImmutable::parse($this->date ?: 'today')->startOfDay();
        $room = $catalog->loadRoomDay($this->room, $date);

        return view('facility::livewire.room-detail', [
            'room' => $room,
            'day' => $date,
            'grid' => $availability->hourlyGrid($room, $date),
            'segments' => $availability->segments($room, $date),
            'canBook' => auth()->user()->hasRole(...FacilityAccess::PEMESAN),
            'canReport' => auth()->user()->hasRole(...FacilityAccess::PELAPOR),
            'needsApproval' => $room->requires_approval || auth()->user()->hasRole(Role::PENGURUS_ORGANISASI),
        ])->title("{$room->code} {$room->name}");
    }
}
