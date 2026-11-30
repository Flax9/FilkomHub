<?php

namespace App\Modules\Facility\Livewire;

use App\Core\Models\Role;
use App\Modules\Facility\FacilityAccess;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\BookingRuleChecker;
use App\Modules\Facility\Services\RoomAvailabilityService;
use App\Modules\Facility\Services\RoomCatalogService;
use App\Modules\Facility\Services\TimeSlot;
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

        // Batas pengajuan H-n atau tanggal lewat berlaku untuk seluruh hari (DEF-08): jangan tawarkan booking.
        $dateBlock = null;
        if ($room->rule) {
            $opens = $room->rule->opensAtMinutes();
            $probe = new TimeSlot($date, $opens, min($opens + 60, 24 * 60));
            $error = app(BookingRuleChecker::class)->check($room, $probe, null, CarbonImmutable::now())->errors['date'] ?? null;
            $dateBlock = $error === null ? null : preg_split('/(?<=\.)\s+(?=[A-Z])/u', $error)[0];
        }

        return view('facility::livewire.room-detail', [
            'dateBlock' => $dateBlock,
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
