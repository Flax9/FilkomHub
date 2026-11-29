<?php

namespace App\Modules\Facility\Services;

use App\Core\Contracts\Events\NotificationRequested;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\BookingStatusHistory;
use Illuminate\Database\QueryException;

/**
 * Pencatatan bersama untuk setiap perubahan status booking: riwayat status, audit log (FAC-NF-08),
 * notifikasi ke Portal dengan kunci idempotensi (FAC-F-06, FAC-AC-03.1), dan pengaman exclusion constraint.
 */
class BookingJournal
{
    /** SQLSTATE PostgreSQL untuk pelanggaran exclusion constraint. */
    private const EXCLUSION_VIOLATION = '23P01';

    public function __construct(private readonly AuditLogger $audit) {}

    public function recordStatus(Booking $booking, string $status, ?int $actorId, ?string $reason = null): BookingStatusHistory
    {
        return BookingStatusHistory::query()->create([
            'booking_id' => $booking->id, 'status' => $status, 'actor_user_id' => $actorId, 'reason' => $reason,
        ]);
    }

    /** @param  array<string, mixed>|null  $old */
    public function audit(?int $actorId, string $action, Booking $booking, ?array $old = null): void
    {
        $this->audit->log($actorId, $action, 'booking', $booking->id, $old, $this->snapshot($booking));
    }

    /** Kunci idempotensi unik per perubahan status: facility:booking-<event>:<booking>:<riwayat>. */
    public function notify(Booking $booking, string $event, BookingStatusHistory $history, string $level, string $title, string $message): void
    {
        $this->notifyWithKey($booking, "facility:booking-{$event}:{$booking->id}:{$history->id}", $level, $title, $message);
    }

    /** Notifikasi ke pemesan dengan tautan ke detail booking (Booking saya) dan kunci idempotensi tertentu. */
    public function notifyWithKey(Booking $booking, string $idempotencyKey, string $level, string $title, string $message): void
    {
        NotificationRequested::dispatch(
            $booking->user_id,
            'facility',
            $title,
            $message,
            route('facility.bookings.index', ['booking' => $booking->code]),
            $level,
            $idempotencyKey,
        );
    }

    /**
     * Pengaman terakhir: bila dua transaksi lolos pemeriksaan bersamaan, database menolak yang kedua.
     *
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     *
     * @throws BookingRejected
     */
    public function guardOverlap(callable $work): mixed
    {
        try {
            return $work();
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? $e->getCode()) === self::EXCLUSION_VIOLATION) {
                throw new BookingRejected(['conflict' => 'Waktu ini baru saja dibooking orang lain. Pilih jam lain atau ruang lain.']);
            }

            throw $e;
        }
    }

    public function roomLabel(Booking $booking): string
    {
        return "{$booking->room->code} {$booking->room->name}";
    }

    /** @return array<string, mixed> */
    public function snapshot(Booking $booking): array
    {
        return [
            'code' => $booking->code,
            'room_id' => $booking->room_id,
            'title' => $booking->title,
            'starts_at' => $booking->starts_at->toDateTimeString(),
            'ends_at' => $booking->ends_at->toDateTimeString(),
            'status' => $booking->status,
        ];
    }
}
