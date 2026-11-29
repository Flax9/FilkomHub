<?php

namespace App\Modules\Facility\Services;

use App\Core\Models\User;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Verifikasi booking sah oleh petugas keamanan (FAC-F-12; FAC-AC-07.1 s.d. 07.4).
 *
 * Petugas memilih ruang, lalu melihat booking Disetujui pada tanggal itu dengan data minimum:
 * nama pemesan, kegiatan, dan waktu. Setiap pemeriksaan dicatat di audit log.
 */
class SecurityVerificationService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Booking sah (Disetujui) pada ruang dan tanggal, terurut waktu mulai, dengan data minimum saja.
     *
     * @return Collection<int, array{booker: string, title: string, starts_at: CarbonImmutable, ends_at: CarbonImmutable, ongoing: bool}>
     */
    public function approvedBookings(Room $room, CarbonImmutable $date, ?CarbonImmutable $now = null): Collection
    {
        $now ??= CarbonImmutable::now();
        $dayStart = $date->startOfDay();

        $bookings = Booking::query()
            ->where('room_id', $room->id)
            ->where('status', Booking::STATUS_DISETUJUI)
            ->where('starts_at', '<', $dayStart->addDay())
            ->where('ends_at', '>', $dayStart)
            ->orderBy('starts_at')
            ->get(['user_id', 'title', 'starts_at', 'ends_at']);

        $names = User::query()->whereIn('id', $bookings->pluck('user_id')->unique())->pluck('name', 'id');

        return $bookings->map(fn (Booking $b) => [
            'booker' => $names[$b->user_id] ?? 'Tidak dikenal',
            'title' => $b->title,
            'starts_at' => $b->starts_at,
            'ends_at' => $b->ends_at,
            'ongoing' => $b->starts_at <= $now && $b->ends_at > $now,
        ])->values();
    }

    /** Catat bahwa petugas memeriksa booking sah pada ruang dan tanggal ini (FAC-AC-07.4). */
    public function logCheck(User $officer, Room $room, CarbonImmutable $date, int $found): void
    {
        $this->audit->log($officer->id, 'booking.verify_view', 'room', $room->code, null, [
            'date' => $date->toDateString(),
            'approved_bookings' => $found,
        ]);
    }
}
