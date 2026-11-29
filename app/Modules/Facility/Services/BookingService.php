<?php

namespace App\Modules\Facility\Services;

use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ajukan, ubah, dan batalkan booking (FAC-F-03, F-04, F-06, F-08; sequence 4.2).
 *
 * Setiap perubahan berjalan di dalam transaksi yang mengunci baris ruang (SELECT ... FOR UPDATE),
 * sehingga dua pengajuan bersamaan untuk ruang yang sama diproses bergiliran dan yang kedua
 * melihat booking pertama. Exclusion constraint bookings_no_overlap (status Disetujui) adalah
 * pengaman terakhir (FAC-NF-07). Notifikasi ke Portal dikirim setelah commit (FAC-AC-03.1).
 *
 * Pengajuan yang lewat persetujuan boleh bentrok dengan pengajuan lain yang masih Diajukan;
 * admin unit yang memilih (FAC-AC-14.3, keputusan KD-01). Booking yang langsung disetujui
 * tetap ditolak bila bentrok dengan booking aktif apa pun.
 */
class BookingService
{
    public function __construct(
        private readonly BookingRuleChecker $rules,
        private readonly ConflictDetector $conflicts,
        private readonly BookingJournal $journal,
    ) {}

    /** Booking pada ruang ini wajib lewat persetujuan admin unit (FAC-F-07). */
    public function needsApproval(User $user, Room $room): bool
    {
        return $room->requires_approval || $user->hasRole(Role::PENGURUS_ORGANISASI);
    }

    /** Pemeriksaan tanpa menyimpan, untuk panel "Cek aturan ruang" di formulir. */
    public function preview(Room $room, ?TimeSlot $slot, ?int $participants, ?int $ignoreBookingId = null, ?User $user = null): RuleCheck
    {
        $room->loadMissing('rule');
        if ($slot === null) {
            return new RuleCheck;
        }

        $allowPending = $user !== null && $this->needsApproval($user, $room);
        $check = $this->rules->check($room, $slot, $participants, CarbonImmutable::now());
        if (! $check->hasTimeErrors()) {
            $conflict = $this->conflicts->find($room, $slot, $ignoreBookingId, $allowPending);
            $check->rule('Tidak bentrok dengan booking, kuliah, atau perawatan', $conflict === null);
            if ($conflict !== null) {
                $check->fail('conflict', $conflict);
            } elseif ($allowPending && ($pending = count($this->conflicts->pendingOverlaps($room, $slot, $ignoreBookingId))) > 0) {
                $check->notice = "Ada {$pending} pengajuan lain yang menunggu persetujuan untuk waktu ini. Anda tetap bisa mengajukan; "
                    .'admin unit yang memutuskan, dengan kegiatan akademik ditandai sebagai prioritas.';
            }
        }

        return $check;
    }

    /** @throws BookingRejected */
    public function submit(User $user, Room $room, BookingRequest $request): Booking
    {
        [$booking, $history] = $this->journal->guardOverlap(fn () => DB::transaction(function () use ($user, $room, $request) {
            $room = $this->lockRoom($room);
            $needsApproval = $this->needsApproval($user, $room);
            $this->assertAllowed($room, $request->slot, $request->participants, null, $needsApproval);

            $status = $needsApproval ? Booking::STATUS_DIAJUKAN : Booking::STATUS_DISETUJUI;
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

            $history = $this->journal->recordStatus($booking, $status, $user->id);
            $this->journal->audit($user->id, 'booking.create', $booking);

            return [$booking->setRelation('room', $room), $history];
        }));

        $booking->status === Booking::STATUS_DISETUJUI
            ? $this->journal->notify($booking, 'approved', $history, NotificationRequested::LEVEL_PENTING, "Booking disetujui: {$booking->title}",
                "{$this->journal->roomLabel($booking)}, {$booking->scheduleLabel()}. Pengingat dikirim 1 jam sebelum mulai.")
            : $this->journal->notify($booking, 'submitted', $history, NotificationRequested::LEVEL_INFO, "Booking diajukan: {$booking->title}",
                "{$this->journal->roomLabel($booking)}, {$booking->scheduleLabel()}. Menunggu persetujuan admin unit {$booking->room->unitLabel()}.");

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

        [$booking, $history] = $this->journal->guardOverlap(fn () => DB::transaction(function () use ($user, $booking, $slot) {
            $room = $this->lockRoom($booking->room);
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $this->assertOwnChangeable($user, $booking);
            $needsApproval = $this->needsApproval($user, $room);
            $this->assertAllowed($room, $slot, $booking->participants, $booking->id, $needsApproval);

            $old = $this->journal->snapshot($booking);
            $previousStatus = $booking->status;
            $status = $needsApproval ? Booking::STATUS_DIAJUKAN : $previousStatus;

            // Waktu baru: pengingat 1 jam sebelum mulai dikirim ulang untuk waktu baru (FAC-F-19).
            $booking->update(['starts_at' => $slot->start(), 'ends_at' => $slot->end(), 'status' => $status, 'reminder_sent_at' => null]);
            $history = $this->journal->recordStatus($booking, $status, $user->id, 'Waktu diubah');
            $this->journal->audit($user->id, 'booking.reschedule', $booking, $old);

            return [$booking->setRelation('room', $room), $previousStatus !== $status ? $history : null];
        }));

        if ($history !== null) { // status berubah: booking diajukan ulang
            $this->journal->notify($booking, 'resubmitted', $history, NotificationRequested::LEVEL_INFO, "Booking diajukan ulang: {$booking->title}",
                "Waktu baru {$booking->scheduleLabel()} di {$this->journal->roomLabel($booking)}. Menunggu persetujuan admin unit.");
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

            $old = $this->journal->snapshot($booking);
            $booking->update(['status' => Booking::STATUS_DIBATALKAN]);
            $history = $this->journal->recordStatus($booking, Booking::STATUS_DIBATALKAN, $user->id);
            $this->journal->audit($user->id, 'booking.cancel', $booking, $old);

            return [$booking, $history];
        });

        $this->journal->notify($booking, 'cancelled', $history, NotificationRequested::LEVEL_INFO, "Booking dibatalkan: {$booking->title}",
            "{$this->journal->roomLabel($booking)} pada {$booking->scheduleLabel()} kini tersedia kembali.");

        return $booking;
    }

    // ---------- internal ----------

    private function lockRoom(Room $room): Room
    {
        return Room::query()->with('rule')->lockForUpdate()->findOrFail($room->id);
    }

    /** @throws BookingRejected */
    private function assertAllowed(Room $room, TimeSlot $slot, int $participants, ?int $ignoreBookingId = null, bool $allowPending = false): void
    {
        $check = $this->rules->check($room, $slot, $participants, CarbonImmutable::now());

        if (! $check->hasTimeErrors() && ($conflict = $this->conflicts->find($room, $slot, $ignoreBookingId, $allowPending))) {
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
}
