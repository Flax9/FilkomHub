<?php

namespace App\Modules\Facility\Services;

use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Models\RoomFacility;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Katalog dan pencarian ruang (FAC-F-01, FAC-F-02, SCR-12, SCR-13).
 */
class RoomCatalogService
{
    public function __construct(private readonly RoomAvailabilityService $availability) {}

    /**
     * Ruang yang memenuhi semua filter beserta statusnya pada $slot, yang tersedia lebih dulu.
     *
     * @param  array{type?: ?string, min_capacity?: ?int, building?: ?string, facilities?: list<string>}  $filters
     * @return Collection<int, array{room: Room, availability: Availability, segments: list<array{start: int, end: int, kind: string, label: string}>}>
     */
    public function search(array $filters, TimeSlot $slot): Collection
    {
        $query = Room::query()->orderBy('code');

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (! empty($filters['min_capacity'])) {
            $query->where('capacity', '>=', (int) $filters['min_capacity']);
        }
        if (! empty($filters['building'])) {
            $query->where('building', $filters['building']);
        }
        foreach ($filters['facilities'] ?? [] as $facility) {
            $query->whereHas('facilities', fn (Builder $q) => $q->where('name', $facility));
        }

        return $this->loadDay($query, $slot->date)->get()
            ->map(fn (Room $room) => [
                'room' => $room,
                'availability' => $this->availability->evaluate($room, $slot),
                'segments' => $this->availability->segments($room, $slot->date),
            ])
            ->sortBy(fn (array $row) => [$row['availability']->sortKey(), $row['room']->code])
            ->values();
    }

    /** Muat relasi yang dibutuhkan RoomAvailabilityService untuk satu ruang dan tanggal. */
    public function loadRoomDay(Room $room, CarbonImmutable $date): Room
    {
        return $room->load($this->dayRelations($date));
    }

    /**
     * Pilihan filter dari data ruang yang ada.
     *
     * @return array{types: list<string>, buildings: list<string>, facilities: list<string>}
     */
    public function filterOptions(): array
    {
        return [
            'types' => Room::query()->distinct()->orderBy('type')->pluck('type')->all(),
            'buildings' => Room::query()->distinct()->orderBy('building')->pluck('building')->all(),
            'facilities' => RoomFacility::query()->distinct()->orderBy('name')->pluck('name')->all(),
        ];
    }

    /**
     * @param  Builder<Room>  $query
     * @return Builder<Room>
     */
    private function loadDay(Builder $query, CarbonImmutable $date): Builder
    {
        return $query->with($this->dayRelations($date));
    }

    /** @return array<string, \Closure|string> */
    private function dayRelations(CarbonImmutable $date): array
    {
        $dayStart = $date->startOfDay();
        $dayEnd = $dayStart->addDay();

        return [
            'rule',
            'facilities',
            'classSchedules' => fn (HasMany $q) => $q->where('weekday', $dayStart->isoWeekday()),
            'maintenanceSchedules' => fn (HasMany $q) => $q->where('starts_at', '<', $dayEnd)->where('ends_at', '>', $dayStart),
            'bookings' => fn (HasMany $q) => $q->whereIn('status', Booking::ACTIVE_STATUSES)
                ->where('starts_at', '<', $dayEnd)->where('ends_at', '>', $dayStart),
        ];
    }
}
