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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Persetujuan booking oleh admin unit pemilik ruang (FAC-F-07; FAC-AC-04.1 s.d. 04.4, 14.3; SCR-17).
 *
 * Sistem tidak memilih pemenang. Admin memutuskan; sistem menandai pengajuan yang bentrok dan
 * kegiatan akademik sebagai prioritas (keputusan KD-02: penanda saja), memeriksa ulang bentrok saat
 * menyetujui, otomatis menolak pengajuan lain yang bentrok dengan yang disetujui (KD-03), dan
 * mengubah pengajuan yang tidak diputuskan sampai waktu mulai menjadi Kedaluwarsa (FAC-AC-04.4).
 */
class BookingApprovalService
{
    public const AUTO_REJECT_REASON = 'Waktu ini sudah disetujui untuk kegiatan lain. Silakan pilih jam atau ruang lain.';

    public function __construct(
        private readonly ConflictDetector $conflicts,
        private readonly BookingJournal $journal,
    ) {}

    /**
     * Antrean pengajuan unit admin. Urutan: kelompok bentrok menurut waktu mulai terdekat; di dalam
     * kelompok, kegiatan akademik lebih dulu lalu yang diajukan lebih dulu (keputusan KD-02).
     *
     * @return Collection<int, array{booking: Booking, clash: bool, priority: bool}>
     */
    public function queue(User $admin): Collection
    {
        $pending = Booking::query()
            ->with('room.rule')
            ->where('status', Booking::STATUS_DIAJUKAN)
            ->whereHas('room', fn ($q) => $q->where('unit', $this->unitOf($admin)))
            ->orderBy('starts_at')
            ->get();

        return $this->groupClashes($pending);
    }

    /** @return Collection<int, Booking> keputusan terakhir di unit admin, terbaru dulu */
    public function decisions(User $admin, int $limit = 50): Collection
    {
        return Booking::query()
            ->with('room')
            ->whereNotNull('decided_at')
            ->whereHas('room', fn ($q) => $q->where('unit', $this->unitOf($admin)))
            ->orderByDesc('decided_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Setujui satu pengajuan; pengajuan lain yang bentrok otomatis ditolak.
     *
     * @return list<Booking> pengajuan yang otomatis ditolak
     *
     * @throws BookingRejected|AuthorizationException
     */
    public function approve(User $admin, Booking $booking): array
    {
        [$booking, $history, $rejected] = $this->journal->guardOverlap(fn () => DB::transaction(function () use ($admin, $booking) {
            $room = Room::query()->with('rule')->lockForUpdate()->findOrFail($booking->room_id);
            $booking = $this->lockDecidable($admin, $booking, $room);

            // Periksa ulang terhadap booking disetujui, jadwal kuliah terbaru, perawatan, dan status ruang.
            $slot = new TimeSlot($booking->starts_at->startOfDay(),
                TimeSlot::minutesWithin($booking->starts_at->startOfDay(), $booking->starts_at),
                TimeSlot::minutesWithin($booking->starts_at->startOfDay(), $booking->ends_at));
            if ($conflict = $this->conflicts->find($room, $slot, $booking->id, allowPending: true)) {
                throw new BookingRejected(['conflict' => "Tidak bisa disetujui. {$conflict} Tolak pengajuan ini dengan alasan."]);
            }

            $old = $this->journal->snapshot($booking);
            $booking->update(['status' => Booking::STATUS_DISETUJUI, 'decided_by' => $admin->id, 'decided_at' => CarbonImmutable::now()]);
            $history = $this->journal->recordStatus($booking, Booking::STATUS_DISETUJUI, $admin->id);
            $this->journal->audit($admin->id, 'booking.approve', $booking, $old);

            $rejected = [];
            foreach ($this->conflicts->pendingOverlaps($room, $slot, $booking->id) as $candidate) {
                $other = Booking::query()->lockForUpdate()->find($candidate->id);
                if ($other === null || $other->status !== Booking::STATUS_DIAJUKAN) {
                    continue; // dibatalkan pemesannya di saat yang sama
                }
                $rejected[] = [$this->decideReject($admin, $other->setRelation('room', $room), self::AUTO_REJECT_REASON, 'booking.auto_reject'), $other];
            }

            return [$booking->setRelation('room', $room), $history, $rejected];
        }));

        $this->journal->notify($booking, 'approved', $history, NotificationRequested::LEVEL_PENTING, "Booking disetujui: {$booking->title}",
            "{$this->journal->roomLabel($booking)}, {$booking->scheduleLabel()}. Pengingat dikirim 1 jam sebelum mulai.");

        foreach ($rejected as [$rejectHistory, $other]) {
            $this->notifyRejected($other, $rejectHistory, self::AUTO_REJECT_REASON);
        }

        return array_map(fn (array $pair) => $pair[1], $rejected);
    }

    /** @throws BookingRejected|AuthorizationException */
    public function reject(User $admin, Booking $booking, string $reason): Booking
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new BookingRejected(['reason' => 'Alasan wajib diisi saat menolak (minimal 5 karakter), agar pemesan tahu apa yang harus diubah.']);
        }

        [$booking, $history] = DB::transaction(function () use ($admin, $booking, $reason) {
            $room = Room::query()->findOrFail($booking->room_id);
            $booking = $this->lockDecidable($admin, $booking, $room);

            return [$booking, $this->decideReject($admin, $booking, $reason, 'booking.reject')];
        });

        $this->notifyRejected($booking, $history, $reason);

        return $booking;
    }

    /**
     * Pengajuan yang tidak diputuskan sampai waktu mulai menjadi Kedaluwarsa (FAC-AC-04.4).
     * Dijalankan penjadwal tiap menit (facility:expire-bookings).
     *
     * @return int jumlah booking yang kedaluwarsa
     */
    public function expireOverdue(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();
        $expired = 0;

        $overdue = Booking::query()
            ->where('status', Booking::STATUS_DIAJUKAN)
            ->where('starts_at', '<=', $now)
            ->pluck('id');

        foreach ($overdue as $id) {
            $result = DB::transaction(function () use ($id, $now) {
                $booking = Booking::query()->with('room')->lockForUpdate()->find($id);
                if ($booking === null || $booking->status !== Booking::STATUS_DIAJUKAN) {
                    return null; // sudah diputuskan di antara pembacaan dan penguncian
                }

                $old = $this->journal->snapshot($booking);
                $booking->update(['status' => Booking::STATUS_KEDALUWARSA, 'decided_by' => null, 'decided_at' => $now]);
                $history = $this->journal->recordStatus($booking, Booking::STATUS_KEDALUWARSA, null, 'Tidak diputuskan sebelum waktu mulai');
                $this->journal->audit(null, 'booking.expire', $booking, $old);

                return [$booking, $history];
            });

            if ($result !== null) {
                [$booking, $history] = $result;
                $this->journal->notify($booking, 'expired', $history, NotificationRequested::LEVEL_PENTING, "Booking kedaluwarsa: {$booking->title}",
                    "{$this->journal->roomLabel($booking)}, {$booking->scheduleLabel()} tidak diputuskan admin sebelum waktu mulai. Ajukan ulang bila masih diperlukan.");
                $expired++;
            }
        }

        return $expired;
    }

    // ---------- internal ----------

    private function unitOf(User $admin): string
    {
        return (string) $admin->unit;
    }

    /** @throws BookingRejected|AuthorizationException */
    private function lockDecidable(User $admin, Booking $booking, Room $room): Booking
    {
        if (! $admin->hasRole(Role::ADMIN_FASILITAS) || $admin->unit === null || $admin->unit !== $room->unit) {
            throw new AuthorizationException('Booking ini milik ruang unit lain.');
        }

        $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
        if ($booking->status !== Booking::STATUS_DIAJUKAN) {
            throw new BookingRejected(['booking' => "Booking ini sudah berstatus {$booking->statusLabel()}. Muat ulang antrean."]);
        }
        if (! $booking->starts_at->isFuture()) {
            throw new BookingRejected(['booking' => 'Waktu mulai booking ini sudah lewat, jadi tidak bisa diputuskan lagi.']);
        }

        return $booking->setRelation('room', $room);
    }

    private function decideReject(User $admin, Booking $booking, string $reason, string $action): BookingStatusHistory
    {
        $old = $this->journal->snapshot($booking);
        $booking->update([
            'status' => Booking::STATUS_DITOLAK, 'rejection_reason' => $reason,
            'decided_by' => $admin->id, 'decided_at' => CarbonImmutable::now(),
        ]);
        $history = $this->journal->recordStatus($booking, Booking::STATUS_DITOLAK, $admin->id, $reason);
        $this->journal->audit($admin->id, $action, $booking, $old);

        return $history;
    }

    private function notifyRejected(Booking $booking, BookingStatusHistory $history, string $reason): void
    {
        $this->journal->notify($booking, 'rejected', $history, NotificationRequested::LEVEL_PENTING, "Booking ditolak: {$booking->title}",
            "{$this->journal->roomLabel($booking)}, {$booking->scheduleLabel()}. Alasan: {$reason}");
    }

    /**
     * Kelompokkan pengajuan yang saling beririsan pada ruang yang sama.
     *
     * @param  Collection<int, Booking>  $pending
     * @return Collection<int, array{booking: Booking, clash: bool, priority: bool}>
     */
    private function groupClashes(Collection $pending): Collection
    {
        $groups = [];
        foreach ($pending->groupBy('room_id') as $roomBookings) {
            $current = [];
            $currentEnd = null;
            foreach ($roomBookings->sortBy('starts_at') as $booking) {
                if ($current !== [] && $booking->starts_at < $currentEnd) {
                    $current[] = $booking;
                    $currentEnd = max($currentEnd, $booking->ends_at);

                    continue;
                }
                if ($current !== []) {
                    $groups[] = $current;
                }
                $current = [$booking];
                $currentEnd = $booking->ends_at;
            }
            if ($current !== []) {
                $groups[] = $current;
            }
        }

        usort($groups, fn (array $a, array $b) => $a[0]->starts_at <=> $b[0]->starts_at ?: $a[0]->room->code <=> $b[0]->room->code);

        return collect($groups)->flatMap(function (array $group) {
            $clash = count($group) > 1;
            $hasAcademic = collect($group)->contains(fn (Booking $b) => $b->activity_type === Booking::ACTIVITY_AKADEMIK);
            $hasOther = collect($group)->contains(fn (Booking $b) => $b->activity_type !== Booking::ACTIVITY_AKADEMIK);

            return collect($group)
                ->sortBy(fn (Booking $b) => [$b->activity_type === Booking::ACTIVITY_AKADEMIK ? 0 : 1, $b->created_at->getTimestamp(), $b->id])
                ->map(fn (Booking $b) => [
                    'booking' => $b,
                    'clash' => $clash,
                    // AC-14.3: akademik ditandai prioritas bila bersaing dengan kegiatan non-akademik
                    'priority' => $clash && $hasAcademic && $hasOther && $b->activity_type === Booking::ACTIVITY_AKADEMIK,
                ])
                ->values();
        })->values();
    }
}
