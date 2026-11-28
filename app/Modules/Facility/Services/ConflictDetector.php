<?php

namespace App\Modules\Facility\Services;

use App\Modules\Facility\Models\Room;

/**
 * Memeriksa tiga sumber bentrok (FAC-F-04): booking aktif lain, jadwal kuliah, dan perawatan,
 * plus ruang nonaktif. Dipanggil di dalam transaksi yang mengunci baris ruang (BookingService);
 * exclusion constraint bookings_no_overlap menjadi pengaman terakhir.
 */
class ConflictDetector
{
    public function __construct(
        private readonly RoomCatalogService $catalog,
        private readonly RoomAvailabilityService $availability,
    ) {}

    /** Pesan penyebab bentrok, atau null bila waktu itu bebas. */
    public function find(Room $room, TimeSlot $slot, ?int $ignoreBookingId = null): ?string
    {
        $room = $this->catalog->loadRoomDay($room, $slot->date); // muat ulang data hari itu
        $result = $this->availability->evaluate($room, $slot, $ignoreBookingId);

        if ($result->isAvailable() || $result->kind === 'jam') {
            return null; // jam operasional dilaporkan BookingRuleChecker
        }

        return match ($result->kind) {
            'booking' => 'Bentrok dengan booking lain: '.str_replace('Sudah dibooking ', '', (string) $result->reason).'.',
            'nonaktif' => "{$result->reason}. Pilih ruang lain.",
            default => 'Bentrok dengan '.lcfirst((string) $result->reason).'.',
        };
    }
}
