<?php

namespace App\Modules\Facility\Services;

use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\BookingStatusHistory;
use App\Modules\Facility\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ajukan, ubah, dan batalkan booking (FAC-F-03, F-04, F-06, F-08; sequence 4.2).
 *
 * Setiap perubahan berjalan di dalam transaksi yang mengunci baris ruang (SELECT ... FOR UPDATE),
 * sehingga dua pengajuan bersamaan untuk ruang yang sama diproses bergiliran dan yang kedua
 * melihat booking pertama. Exclusion constraint bookings_no_overlap adalah pengaman terakhir
 * (FAC-NF-07). Notifikasi ke Portal dikirim setelah commit dengan kunci idempotensi (FAC-AC-03.1).
 */
class BookingService
{
    /** SQLSTATE PostgreSQL untuk pelanggaran exclusion constraint. */
    private const EXCLUSION_VIOLATION = '23P01';

    public function __construct(
        private readonly BookingRuleChecker $rules,
        private readonly ConflictDetector $conflicts,
        private readonly AuditLogger $audit,
    ) {}

    /** Booking pada ruang ini wajib lewat persetujuan admin unit (FAC-F-07). */
    public function needsApproval(User $user, Room $room): bool
    {
        return $room->requires_approval || $user->hasRole(Role::PENGURUS_ORGANISASI);
    }

    /** Pemeriksaan tanpa menyimpan, untuk panel "Cek aturan ruang" di formulir. */
    public function preview(Room $room, ?TimeSlot $slot, ?int $participants, ?int $ignoreBookingId = null): RuleCheck
    {
        $room->loadMissing('rule');
        if ($slot === null) {
            return new RuleCheck;
        }

        $check = $this->rules->check($room, $slot, $participants, CarbonImmutable::now());
        if (! $check->hasTimeErrors()) {
            $conflict = $this->conflicts->find($room, $slot, $ignoreBookingId);
            $check->rule('Tidak bentrok dengan booking, kuliah, atau perawatan', $conflict === null);
            if ($conflict !== null) {
                $check->fail('conflict', $conflict);
            }
        }

        return $check;
    }

    /** @throws BookingRejected */
    public function submit(User $user, Room $room, BookingRequest $request): Booking
    {
        [$booking, $history] = $this->guardOverlap(fn () => DB::transaction(function () use ($user, $room, $request) {
            $room = $this->lockRoom($room);
            $this->assertAllowed($room, $request->slot, $request->participants);

            $status = $this->needsApproval($user, $room) ? Booking::STATUS_DIAJUKAN : Booking::STATUS_DISETUJUI;
            $booking = Booking::query()->create([
                'code' => 'TMP-'.Str::random(12),
                'room_id' => $room->id,
                'user_id' => $user->id,
                'title' => $request->title,
                'activity_type' => $request->activityType,
                'starts_at' => $request->slot->start(),
                'ends_at' => $request->slot->end(),
                'participants' => $request->participants,
                'person_in_charge' => $request->personInCharge,
                'needs' => $request->needs,
                'note' => $request->note,
                'status' => $status,
            ]);
            $booking->update(['code' => sprintf('BK-%s-%04d', $booking->created_at->format('ym'), $booking->id)]);

            $history = $this->recordStatus($booking, $status, $user->id);
            $this->audit->log($user->id, 'booking.create', 'booking', $booking->id, null, $this->snapshot($booking));

            return [$booking->setRelation('room', $room), $history];
        }));

        $booking->status === Booking::STATUS_DISETUJUI
            ? $this->notify($booking, 'approved', $history, NotificationRequested::LEVEL_PENTING, "Booking disetujui: {$booking->title}",
                "{$this->roomLabel($booking)}, {$booking->scheduleLabel()}. Pengingat dikirim 1 jam sebelum mulai.")
            : $this->notify($booking, 'submitted', $history, NotificationRequested::LEVEL_INFO, "Booking diajukan: {$booking->title}",
                "{$this->roomLabel($booking)}, {$booking->scheduleLabel()}. Menunggu persetujuan admin unit {$booking->room->unitLabel()}.");

        return $booking;
    }

    /**
     * Ubah waktu booking milik sendiri sebelum dimulai; waktu baru diperiksa ulang (FAC-AC-02.5).
     * Pada ruang yang perlu persetujuan, booking diajukan ulang.
     *
     * @throws BookingRejected|AuthorizationException
     */
    public function reschedule(User $user, Booking $booking, TimeSlot $slot): Booking
    {
        $this->assertOwnChangeable($user, $booking);

        [$booking, $history] = $this->guardOverlap(fn () => DB::transaction(function () use ($user, $booking, $slot) {
            $room = $this->lockRoom($booking->room);
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $this->assertOwnChangeable($user, $booking);
            $this->assertAllowed($room, $slot, $booking->participants, $booking->id);

            $old = $this->snapshot($booking);
            $previousStatus = $booking->status;
            $status = $this->needsApproval($user, $room) ? Booking::STATUS_DIAJUKAN : $previousStatus;

            $booking->update(['starts_at' => $slot->start(), 'ends_at' => $slot->end(), 'status' => $status]);
            $history = $this->recordStatus($booking, $status, $user->id, 'Waktu diubah');
            $this->audit->log($user->id, 'booking.reschedule', 'booking', $booking->id, $old, $this->snapshot($booking));

            return [$booking->setRelation('room', $room), $previousStatus !== $status ? $history : null];
        }));

        if ($history !== null) { // status berubah: booking diajukan ulang
            $this->notify($booking, 'resubmitted', $history, NotificationRequested::LEVEL_INFO, "Booking diajukan ulang: {$booking->title}",
                "Waktu baru {$booking->scheduleLabel()} di {$this->roomLabel($booking)}. Menunggu persetujuan admin unit.");
        }

        return $booking;
    }

    /**
     * Batalkan booking milik sendiri sebelum dimulai; ruang langsung tersedia kembali.
     *
     * @throws BookingRejected|AuthorizationException
     */
    public function cancel(User $user, Booking $booking): Booking
    {
        $this->assertOwnChangeable($user, $booking);

        [$booking, $history] = DB::transaction(function () use ($user, $booking) {
            $booking = Booking::query()->with('room')->lockForUpdate()->findOrFail($booking->id);
            $this->assertOwnChangeable($user, $booking);

            $old = $this->snapshot($booking);
            $booking->update(['status' => Booking::STATUS_DIBATALKAN]);
            $history = $this->recordStatus($booking, Booking::STATUS_DIBATALKAN, $user->id);
            $this->audit->log($user->id, 'booking.cancel', 'booking', $booking->id, $old, $this->snapshot($booking));

            return [$booking, $history];
        });

        $this->notify($booking, 'cancelled', $history, NotificationRequested::LEVEL_INFO, "Booking dibatalkan: {$booking->title}",
            "{$this->roomLabel($booking)} pada {$booking->scheduleLabel()} kini tersedia kembali.");

        return $booking;
    }

    // ---------- internal ----------

    private function lockRoom(Room $room): Room
    {
        return Room::query()->with('rule')->lockForUpdate()->findOrFail($room->id);
    }

    /** @throws BookingRejected */
    private function assertAllowed(Room $room, TimeSlot $slot, int $participants, ?int $ignoreBookingId = null): void
    {
        $check = $this->rules->check($room, $slot, $participants, CarbonImmutable::now());

        if (! $check->hasTimeErrors() && ($conflict = $this->conflicts->find($room, $slot, $ignoreBookingId))) {
            $check->fail('conflict', $conflict);
        }

        if (! $check->passes()) {
            throw new BookingRejected($check->errors);
        }
    }

    /** @throws BookingRejected|AuthorizationException */
    private function assertOwnChangeable(User $user, Booking $booking): void
    {
        if ($booking->user_id !== $user->id) {
            throw new AuthorizationException('Booking ini bukan milik Anda.');
        }

        if (! $booking->isChangeable()) {
            throw new BookingRejected(['booking' => 'Booking ini tidak bisa diubah lagi: sudah dimulai, selesai, atau tidak aktif.']);
        }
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
    private function guardOverlap(callable $work): mixed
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

    private function recordStatus(Booking $booking, string $status, ?int $actorId, ?string $reason = null): BookingStatusHistory
    {
        return BookingStatusHistory::query()->create([
            'booking_id' => $booking->id, 'status' => $status, 'actor_user_id' => $actorId, 'reason' => $reason,
        ]);
    }

    /** Kunci idempotensi unik per perubahan status: facility:booking-<event>:<booking>:<riwayat>. */
    private function notify(Booking $booking, string $event, BookingStatusHistory $history, string $level, string $title, string $message): void
    {
        NotificationRequested::dispatch(
            $booking->user_id,
            'facility',
            $title,
            $message,
            route('facility.bookings.index', ['booking' => $booking->code]),
            $level,
            "facility:booking-{$event}:{$booking->id}:{$history->id}",
        );
    }

    private function roomLabel(Booking $booking): string
    {
        return "{$booking->room->code} {$booking->room->name}";
    }

    /** @return array<string, mixed> */
    private function snapshot(Booking $booking): array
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
