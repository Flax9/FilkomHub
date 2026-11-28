<?php

namespace App\Modules\Facility\Services;

use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\MaintenanceSchedule;
use App\Modules\Facility\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Jadwal perawatan ruang oleh admin unit (FAC-F-14; FAC-AC-09.1 s.d. 09.4; keputusan KD-11).
 *
 * - Perawatan sekali atau mingguan sampai tanggal tertentu; ruang tidak tersedia selama perawatan.
 * - Booking aktif yang bentrok ditampilkan dulu; setelah admin mengonfirmasi, booking itu dibatalkan dan
 *   pemesannya diberi notifikasi Penting (sama dengan KD-05 saat ruang dinonaktifkan).
 * - Perawatan yang dibatalkan dihapus, atau diakhiri sekarang bila sedang berlangsung; ruang tersedia kembali.
 */
class MaintenanceService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly BookingJournal $journal,
    ) {}

    /**
     * Perawatan di unit admin: berjalan dan akan datang, atau riwayat (sudah selesai).
     *
     * @return Collection<int, MaintenanceSchedule>
     */
    public function list(User $admin, bool $history = false): Collection
    {
        $now = CarbonImmutable::now();

        return MaintenanceSchedule::query()
            ->with('room')
            ->whereHas('room', fn ($q) => $q->where('unit', $this->unitOf($admin)))
            ->when($history, fn ($q) => $q->where('ends_at', '<=', $now)->orderByDesc('starts_at')->limit(50),
                fn ($q) => $q->where('ends_at', '>', $now)->orderBy('starts_at'))
            ->get();
    }

    /**
     * Booking aktif (Diajukan/Disetujui) yang bentrok dengan salah satu kejadian perawatan (FAC-AC-09.3).
     *
     * @return Collection<int, Booking>
     *
     * @throws BookingRejected|AuthorizationException
     */
    public function affectedBookings(User $admin, Room $room, MaintenanceRequest $request): Collection
    {
        $this->assertManages($admin, $room);
        $this->validate($room, $request);

        return $this->overlappingBookings($room, $request->occurrences());
    }

    /**
     * Simpan jadwal. Bila ada booking bentrok dan $cancelAffected false, ditolak dengan galat 'affected'
     * agar admin mengonfirmasi dulu.
     *
     * @return array{schedules: list<MaintenanceSchedule>, cancelled: list<Booking>}
     *
     * @throws BookingRejected|AuthorizationException
     */
    public function schedule(User $admin, Room $room, MaintenanceRequest $request, bool $cancelAffected = false): array
    {
        $this->assertManages($admin, $room);
        $this->validate($room, $request);

        [$schedules, $cancelled] = DB::transaction(function () use ($admin, $room, $request, $cancelAffected) {
            $room = Room::query()->lockForUpdate()->findOrFail($room->id);
            $occurrences = $request->occurrences();
            $affected = $this->overlappingBookings($room, $occurrences);

            if ($affected->isNotEmpty() && ! $cancelAffected) {
                throw new BookingRejected(['affected' => "Ada {$affected->count()} booking yang bentrok dengan jadwal perawatan ini. Periksa daftarnya lalu konfirmasi pembatalan."]);
            }

            $series = count($occurrences) > 1 ? (string) Str::uuid() : null;
            $schedules = [];
            foreach ($occurrences as [$start, $end]) {
                $schedule = MaintenanceSchedule::query()->create([
                    'room_id' => $room->id, 'series_id' => $series, 'starts_at' => $start, 'ends_at' => $end,
                    'recurrence' => $request->weekly ? MaintenanceSchedule::RECURRENCE_WEEKLY : null,
                    'recurrence_until' => $request->weekly ? $request->until : null,
                    'note' => $request->note, 'created_by' => $admin->id,
                ]);
                $this->audit->log($admin->id, 'maintenance.create', 'maintenance', $schedule->id, null, $this->snapshot($schedule));
                $schedules[] = $schedule->setRelation('room', $room);
            }

            $cancelled = [];
            foreach ($affected->pluck('id') as $id) {
                $booking = Booking::query()->lockForUpdate()->findOrFail($id);
                $before = $this->journal->snapshot($booking);
                $booking->update(['status' => Booking::STATUS_DIBATALKAN]);
                $history = $this->journal->recordStatus($booking, Booking::STATUS_DIBATALKAN, $admin->id, "Ruang dijadwalkan perawatan: {$request->note}");
                $this->journal->audit($admin->id, 'booking.cancel_maintenance', $booking, $before);
                $cancelled[] = [$booking->setRelation('room', $room), $history];
            }

            return [$schedules, $cancelled];
        });

        foreach ($cancelled as [$booking, $history]) {
            $this->journal->notify($booking, 'maintenance', $history, NotificationRequested::LEVEL_PENTING,
                "Booking dibatalkan: ruang dijadwalkan perawatan ({$booking->title})",
                "{$this->journal->roomLabel($booking)} tidak bisa dipakai pada {$booking->scheduleLabel()} karena perawatan ({$request->note}). Silakan booking ruang lain.");
        }

        return ['schedules' => $schedules, 'cancelled' => array_map(fn (array $pair) => $pair[0], $cancelled)];
    }

    /**
     * Batalkan satu kejadian, atau kejadian ini dan seterusnya dalam seri yang sama (FAC-AC-09.4).
     *
     * @return int jumlah kejadian yang dibatalkan
     *
     * @throws AuthorizationException
     */
    public function cancel(User $admin, MaintenanceSchedule $schedule, bool $series = false): int
    {
        $this->assertManages($admin, $schedule->room);

        return DB::transaction(function () use ($admin, $schedule, $series) {
            $targets = $series && $schedule->series_id
                ? MaintenanceSchedule::query()->where('series_id', $schedule->series_id)->where('starts_at', '>=', $schedule->starts_at)->get()
                : collect([$schedule]);

            foreach ($targets as $target) {
                $this->audit->log($admin->id, 'maintenance.cancel', 'maintenance', $target->id, $this->snapshot($target), null);
                $target->delete();
            }

            return $targets->count();
        });
    }

    /**
     * Akhiri perawatan yang sedang berlangsung sekarang; ruang langsung tersedia kembali (FAC-AC-09.4).
     *
     * @throws BookingRejected|AuthorizationException
     */
    public function finishNow(User $admin, MaintenanceSchedule $schedule): MaintenanceSchedule
    {
        $this->assertManages($admin, $schedule->room);
        if (! $schedule->isOngoing()) {
            throw new BookingRejected(['maintenance' => 'Hanya perawatan yang sedang berlangsung yang bisa diakhiri sekarang. Untuk jadwal mendatang, gunakan Batalkan.']);
        }

        $old = $this->snapshot($schedule);
        $schedule->update(['ends_at' => CarbonImmutable::now()]);
        $this->audit->log($admin->id, 'maintenance.finish', 'maintenance', $schedule->id, $old, $this->snapshot($schedule));

        return $schedule;
    }

    // ---------- internal ----------

    /** @throws BookingRejected */
    private function validate(Room $room, MaintenanceRequest $request): void
    {
        $errors = [];
        if (mb_strlen(trim($request->note)) < 3) {
            $errors['note'] = 'Isi keterangan perawatan, mis. "Perbaikan AC".';
        }
        if (! $request->endsAt->greaterThan($request->startsAt)) {
            $errors['end'] = 'Waktu selesai harus setelah waktu mulai.';
        } elseif (! $request->endsAt->greaterThan(CarbonImmutable::now())) {
            $errors['end'] = 'Waktu selesai sudah lewat. Jadwalkan perawatan yang belum selesai.';
        }
        if ($request->weekly && ($request->until === null || $request->until->lessThan($request->startsAt->startOfDay()))) {
            $errors['until'] = 'Isi tanggal akhir pengulangan, sama dengan atau setelah tanggal mulai.';
        }
        if ($errors !== []) {
            throw new BookingRejected($errors);
        }

        foreach ($request->occurrences() as [$start, $end]) {
            $clash = MaintenanceSchedule::query()->where('room_id', $room->id)
                ->where('starts_at', '<', $end)->where('ends_at', '>', $start)->first();
            if ($clash) {
                throw new BookingRejected(['start' => "Sudah ada perawatan di {$room->code} pada {$clash->scheduleLabel()} ({$clash->note}). Ubah waktunya atau batalkan jadwal lama."]);
            }
        }
    }

    /**
     * @param  list<array{0: CarbonImmutable, 1: CarbonImmutable}>  $occurrences
     * @return Collection<int, Booking>
     */
    private function overlappingBookings(Room $room, array $occurrences): Collection
    {
        return Booking::query()
            ->where('room_id', $room->id)
            ->whereIn('status', Booking::ACTIVE_STATUSES)
            ->where('ends_at', '>', CarbonImmutable::now())
            ->where(function ($q) use ($occurrences) {
                foreach ($occurrences as [$start, $end]) {
                    $q->orWhere(fn ($w) => $w->where('starts_at', '<', $end)->where('ends_at', '>', $start));
                }
            })
            ->orderBy('starts_at')
            ->get();
    }

    /** @throws AuthorizationException */
    private function unitOf(User $admin): string
    {
        if (! $admin->hasRole(Role::ADMIN_FASILITAS) || $admin->unit === null) {
            throw new AuthorizationException('Hanya admin fasilitas yang terhubung ke unit yang bisa menjadwalkan perawatan.');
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

    /** @return array<string, mixed> */
    private function snapshot(MaintenanceSchedule $schedule): array
    {
        return [
            'room_id' => $schedule->room_id, 'series_id' => $schedule->series_id,
            'starts_at' => $schedule->starts_at->toDateTimeString(), 'ends_at' => $schedule->ends_at->toDateTimeString(),
            'recurrence' => $schedule->recurrence, 'note' => $schedule->note,
        ];
    }
}
