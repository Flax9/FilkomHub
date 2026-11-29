<?php

namespace App\Modules\Facility\Services;

use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;

/**
 * Memeriksa tiga sumber bentrok (FAC-F-04): booking aktif lain, jadwal kuliah, dan perawatan,
 * plus ruang nonaktif. Dipanggil di dalam transaksi yang mengunci baris ruang (BookingService);
 * exclusion constraint bookings_no_overlap (status Disetujui) menjadi pengaman terakhir.
 *
 * $allowPending = true untuk pengajuan yang akan lewat persetujuan admin: bentrok dengan
 * pengajuan lain yang masih Diajukan tidak dihitung, karena admin yang memilih (FAC-AC-14.3, KD-01).
 */
class ConflictDetector
{
    public function __construct(
        private readonly RoomCatalogService $catalog,
        private readonly RoomAvailabilityService $availability,
    ) {}

    /** Pesan penyebab bentrok, atau null bila waktu itu bebas. */
    public function find(Room $room, TimeSlot $slot, ?int $ignoreBookingId = null, bool $allowPending = false): ?string
    {
        $room = $this->catalog->loadRoomDay($room, $slot->date); // muat ulang data hari itu
        $result = $this->availability->evaluate($room, $slot, $ignoreBookingId, $allowPending);

        if ($result->isAvailable() || $result->kind === 'jam') {
            return null; // jam operasional dilaporkan BookingRuleChecker
        }

        return match ($result->kind) {
            'booking' => 'Bentrok dengan booking lain: '.str_replace('Sudah dibooking ', '', (string) $result->reason).'.',
            'nonaktif' => "{$result->reason}. Pilih ruang lain.",
            default => 'Bentrok dengan '.lcfirst((string) $result->reason).'.',
        };
    }

    /**
     * Pengajuan lain (Diajukan) pada ruang dan waktu yang beririsan. Membaca relasi bookings
     * yang dimuat oleh find() sebelumnya untuk tanggal yang sama.
     *
     * @return list<Booking>
     */
    public function pendingOverlaps(Room $room, TimeSlot $slot, ?int $ignoreBookingId = null): array
    {
        $start = $slot->start();
        $end = $slot->end();

        return $room->loadMissing('bookings')->bookings
            ->filter(fn (Booking $b) => $b->id !== $ignoreBookingId && $b->status === Booking::STATUS_DIAJUKAN
                && $b->starts_at < $end && $b->ends_at > $start)
            ->values()->all();
    }
}
