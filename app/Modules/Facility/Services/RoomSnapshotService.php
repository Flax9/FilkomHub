<?php

namespace App\Modules\Facility\Services;

use App\Core\Contracts\Data\RoomSnapshot;
use App\Core\Contracts\RoomSnapshotProvider;
use Carbon\CarbonImmutable;

/**
 * Isi panel "Hari ini di FILKOM" di halaman masuk (prototipe revisi 3, auth.js):
 * jumlah ruang kosong pada jam ini sampai satu jam ke depan, dan satu ruang unggulan
 * (F2.3 bila kosong) beserta "kosong sampai" dan garis waktunya. Tanpa identitas pemesan.
 */
class RoomSnapshotService implements RoomSnapshotProvider
{
    private const FEATURED_ROOM = 'F2.3';

    public function __construct(
        private readonly RoomCatalogService $catalog,
        private readonly RoomAvailabilityService $availability,
    ) {}

    public function snapshot(CarbonImmutable $now): RoomSnapshot
    {
        $date = $now->startOfDay();
        $from = $now->hour * 60 + $now->minute;
        $slot = new TimeSlot($date, $from, min($from + 60, 1440));

        $rows = $this->catalog->search([], $slot);
        $free = $rows->filter(fn (array $row) => $row['availability']->isAvailable())->values();
        $totalRooms = $rows->filter(fn (array $row) => $row['room']->is_active)->count();

        $featured = $free->first(fn (array $row) => $row['room']->code === self::FEATURED_ROOM) ?? $free->first();

        if ($featured === null) {
            return new RoomSnapshot($free->count(), $totalRooms, $slot->label());
        }

        $room = $featured['room'];
        $until = $this->availability->freeUntil($room, $date, $from);

        return new RoomSnapshot(
            freeCount: $free->count(),
            totalRooms: $totalRooms,
            windowLabel: $slot->label(),
            roomCode: $room->code,
            roomName: $room->name,
            roomFloor: $room->floor,
            freeUntil: TimeSlot::format(min($until, 1439)),
            segments: $featured['segments'],
            pickStart: $from,
            pickEnd: $until,
        );
    }
}
