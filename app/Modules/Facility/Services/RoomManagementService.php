<?php

namespace App\Modules\Facility\Services;

use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Models\RoomFacility;
use App\Modules\Facility\Models\RoomRule;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Kelola data ruang dan aturannya oleh admin unit (FAC-F-09; FAC-AC-05.1 s.d. 05.4; SCR-18).
 *
 * - Admin hanya mengelola ruang milik unitnya; ruang baru otomatis masuk unit admin.
 * - Kode ruang tidak bisa diubah (dipakai di URL dan tautan dari Portal); ruang tidak dihapus, cukup dinonaktifkan.
 * - Perubahan aturan berlaku untuk booking baru dan dicatat di audit log beserta nilai lama dan baru.
 * - Menonaktifkan ruang membatalkan booking mendatang di ruang itu dan memberi tahu pemesannya (keputusan KD-05).
 */
class RoomManagementService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly BookingJournal $journal,
    ) {}

    /** @return Collection<int, Room> ruang unit admin, dengan aturan, fasilitas, dan jumlah booking mendatang */
    public function rooms(User $admin): Collection
    {
        return Room::query()
            ->with(['rule', 'facilities'])
            ->withCount(['bookings as upcoming_count' => fn ($q) => $q->whereIn('status', Booking::ACTIVE_STATUSES)->where('starts_at', '>', CarbonImmutable::now())])
            ->where('unit', $this->unitOf($admin))
            ->orderBy('code')
            ->get();
    }

    /** @throws BookingRejected|AuthorizationException */
    public function create(User $admin, RoomData $data): Room
    {
        $unit = $this->unitOf($admin);
        $code = strtoupper(trim($data->code));

        if (Room::query()->where('code', $code)->exists()) {
            throw new BookingRejected(['code' => "Kode {$code} sudah dipakai ruang lain. Periksa kembali kode ruang."]);
        }

        return DB::transaction(function () use ($admin, $data, $code, $unit) {
            $room = Room::query()->create($data->roomAttributes() + [
                'code' => $code, 'floor' => $data->floor(), 'unit' => $unit, 'is_active' => true,
            ]);
            RoomRule::query()->create($data->ruleAttributes() + ['room_id' => $room->id]);
            $this->syncFacilities($room, $data->facilities);

            $this->audit->log($admin->id, 'room.create', 'room', $room->code, null, $this->snapshot($room->fresh(['rule', 'facilities'])));

            return $room;
        });
    }

    /** Perubahan aturan berlaku untuk booking baru; booking yang sudah ada tidak diubah (FAC-AC-05.4). */
    public function update(User $admin, Room $room, RoomData $data): Room
    {
        $this->assertManages($admin, $room);

        return DB::transaction(function () use ($admin, $room, $data) {
            $room = Room::query()->with(['rule', 'facilities'])->lockForUpdate()->findOrFail($room->id);
            $old = $this->snapshot($room);

            $room->update($data->roomAttributes());
            RoomRule::query()->updateOrCreate(['room_id' => $room->id], $data->ruleAttributes());
            $this->syncFacilities($room, $data->facilities);

            $this->audit->log($admin->id, 'room.update', 'room', $room->code, $old, $this->snapshot($room->fresh(['rule', 'facilities'])));

            return $room;
        });
    }

    /** @return Collection<int, Booking> booking mendatang yang akan terdampak bila ruang dinonaktifkan */
    public function affectedBookings(Room $room): Collection
    {
        return Booking::query()
            ->where('room_id', $room->id)
            ->whereIn('status', Booking::ACTIVE_STATUSES)
            ->where('starts_at', '>', CarbonImmutable::now())
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * Nonaktifkan ruang: booking mendatang dibatalkan dan pemesannya diberi tahu (FAC-AC-05.3, KD-05).
     *
     * @return list<Booking> booking yang dibatalkan
     *
     * @throws BookingRejected|AuthorizationException
     */
    public function deactivate(User $admin, Room $room, string $reason): array
    {
        $this->assertManages($admin, $room);
        $reason = trim($reason);
        if (mb_strlen($reason) < 3) {
            throw new BookingRejected(['reason' => 'Alasan wajib diisi (mis. "Renovasi plafon sampai 30 Nov"). Alasan tampil di pencarian ruang dan dikirim ke pemesan terdampak.']);
        }

        [$room, $cancelled] = DB::transaction(function () use ($admin, $room, $reason) {
            $room = Room::query()->lockForUpdate()->findOrFail($room->id);
            $old = $this->snapshot($room);
            $room->update(['is_active' => false, 'inactive_reason' => $reason]);
            $this->audit->log($admin->id, 'room.deactivate', 'room', $room->code, $old, $this->snapshot($room));

            $cancelled = [];
            foreach ($this->affectedBookings($room)->pluck('id') as $id) {
                $booking = Booking::query()->lockForUpdate()->findOrFail($id);
                $before = $this->journal->snapshot($booking);
                $booking->update(['status' => Booking::STATUS_DIBATALKAN]);
                $history = $this->journal->recordStatus($booking, Booking::STATUS_DIBATALKAN, $admin->id, "Ruang dinonaktifkan: {$reason}");
                $this->journal->audit($admin->id, 'booking.cancel_room_inactive', $booking, $before);
                $cancelled[] = [$booking->setRelation('room', $room), $history];
            }

            return [$room, $cancelled];
        });

        foreach ($cancelled as [$booking, $history]) {
            $this->journal->notify($booking, 'room-inactive', $history, NotificationRequested::LEVEL_PENTING,
                "Booking dibatalkan: ruang dinonaktifkan ({$booking->title})",
                "{$this->journal->roomLabel($booking)} tidak bisa dipakai pada {$booking->scheduleLabel()} ({$reason}). Silakan booking ruang lain.");
        }

        return array_map(fn (array $pair) => $pair[0], $cancelled);
    }

    /** @throws AuthorizationException */
    public function activate(User $admin, Room $room): Room
    {
        $this->assertManages($admin, $room);

        $old = $this->snapshot($room);
        $room->update(['is_active' => true, 'inactive_reason' => null]);
        $this->audit->log($admin->id, 'room.activate', 'room', $room->code, $old, $this->snapshot($room));

        return $room;
    }

    // ---------- internal ----------

    /** @throws AuthorizationException */
    private function unitOf(User $admin): string
    {
        if (! $admin->hasRole(Role::ADMIN_FASILITAS) || $admin->unit === null) {
            throw new AuthorizationException('Hanya admin fasilitas yang terhubung ke unit yang bisa mengelola ruang.');
        }

        return $admin->unit;
    }

    /** @throws AuthorizationException */
    private function assertManages(User $admin, Room $room): void
    {
        if ($this->unitOf($admin) !== $room->unit) {
            throw new AuthorizationException("Ruang {$room->code} dikelola unit lain.");
        }
    }

    /** @param  list<string>  $names */
    private function syncFacilities(Room $room, array $names): void
    {
        $names = array_values(array_unique(array_filter(array_map('trim', $names))));
        RoomFacility::query()->where('room_id', $room->id)->whereNotIn('name', $names)->delete();
        foreach ($names as $name) {
            RoomFacility::query()->firstOrCreate(['room_id' => $room->id, 'name' => $name]);
        }
    }

    /** @return array<string, mixed> */
    private function snapshot(Room $room): array
    {
        $rule = $room->relationLoaded('rule') ? $room->rule : null;

        return [
            'code' => $room->code, 'name' => $room->name, 'type' => $room->type, 'building' => $room->building,
            'capacity' => $room->capacity, 'requires_approval' => $room->requires_approval,
            'is_active' => $room->is_active, 'inactive_reason' => $room->inactive_reason,
            'opens_at' => $rule?->opens_at, 'closes_at' => $rule?->closes_at,
            'max_duration_minutes' => $rule?->max_duration_minutes, 'lead_days' => $rule?->lead_days,
            'facilities' => $room->relationLoaded('facilities') ? $room->facilities->pluck('name')->all() : null,
        ];
    }
}
