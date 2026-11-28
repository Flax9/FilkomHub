<?php

namespace App\Modules\Facility\Services;

use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\ClassSchedule;
use App\Modules\Facility\Models\MaintenanceSchedule;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Models\RoomRule;
use Carbon\CarbonImmutable;

/**
 * Menentukan status ruang dan garis waktu pemakaiannya (FAC-F-01, FAC-AC-01.1, 01.4).
 *
 * Murni: hanya membaca relasi yang sudah dimuat (rule, classSchedules, maintenanceSchedules,
 * bookings) untuk tanggal terkait, lihat RoomCatalogService::loadDay(). Urutan pemeriksaan:
 * nonaktif -> jam operasional -> perawatan -> jadwal kuliah -> booking aktif.
 */
class RoomAvailabilityService
{
    /**
     * @param  bool  $ignorePending  abaikan booking Diajukan: dipakai saat pengajuan pada ruang perlu persetujuan
     *                               boleh bersaing dengan pengajuan lain (FAC-AC-14.3, keputusan KD-01)
     */
    public function evaluate(Room $room, TimeSlot $slot, ?int $ignoreBookingId = null, bool $ignorePending = false): Availability
    {
        if (! $room->is_active) {
            return new Availability(Availability::TIDAK_TERSEDIA, 'nonaktif',
                'Ruang nonaktif'.($room->inactive_reason ? ": {$room->inactive_reason}" : ''));
        }

        $rule = $room->rule;
        if ($rule && ($slot->startMinutes < $rule->opensAtMinutes() || $slot->endMinutes > $rule->closesAtMinutes())) {
            return new Availability(Availability::TIDAK_TERSEDIA, 'jam',
                'Di luar jam operasional ('.TimeSlot::format($rule->opensAtMinutes()).'–'.TimeSlot::format($rule->closesAtMinutes()).')');
        }

        $start = $slot->start();
        $end = $slot->end();

        /** @var MaintenanceSchedule|null $maintenance */
        $maintenance = $room->maintenanceSchedules
            ->first(fn (MaintenanceSchedule $m) => $m->starts_at < $end && $m->ends_at > $start);
        if ($maintenance) {
            return new Availability(Availability::TIDAK_TERSEDIA, 'perawatan',
                "Jadwal perawatan: {$maintenance->note} (".$this->rangeLabel($maintenance->starts_at, $maintenance->ends_at).')');
        }

        /** @var ClassSchedule|null $class */
        $class = $room->classSchedules->first(fn (ClassSchedule $c) => $c->weekday === $slot->date->isoWeekday()
            && RoomRule::toMinutes($c->starts_at) < $slot->endMinutes
            && RoomRule::toMinutes($c->ends_at) > $slot->startMinutes);
        if ($class) {
            return new Availability(Availability::TIDAK_TERSEDIA, 'kuliah',
                "Jadwal kuliah: {$class->label()} (".TimeSlot::format(RoomRule::toMinutes($class->starts_at)).'–'.TimeSlot::format(RoomRule::toMinutes($class->ends_at)).')');
        }

        $overlapping = $room->bookings->filter(fn (Booking $b) => $b->id !== $ignoreBookingId
            && $b->isActive() && $b->starts_at < $end && $b->ends_at > $start
            && ! ($ignorePending && $b->status === Booking::STATUS_DIAJUKAN));
        if ($overlapping->isNotEmpty()) {
            // Tampilkan booking yang sudah disetujui lebih dulu; bila semuanya masih menunggu, tandai pendingOnly.
            $approved = $overlapping->first(fn (Booking $b) => $b->status === Booking::STATUS_DISETUJUI);
            /** @var Booking $booking */
            $booking = $approved ?? $overlapping->first();

            return new Availability(Availability::TERPAKAI, 'booking',
                'Sudah dibooking '.$this->rangeLabel($booking->starts_at, $booking->ends_at)
                .($approved === null ? ' (menunggu persetujuan)' : ''),
                pendingOnly: $approved === null);
        }

        return Availability::available();
    }

    /**
     * Segmen pemakaian ruang pada satu tanggal, untuk garis waktu 07.00–22.00.
     *
     * @return list<array{start: int, end: int, kind: string, label: string}>
     */
    public function segments(Room $room, CarbonImmutable $date): array
    {
        $day = $date->startOfDay();

        if (! $room->is_active) {
            return [['start' => 0, 'end' => 1440, 'kind' => 'tutup', 'label' => 'Ruang nonaktif']];
        }

        $segments = [];
        if ($rule = $room->rule) {
            $segments[] = ['start' => 0, 'end' => $rule->opensAtMinutes(), 'kind' => 'tutup', 'label' => 'Tutup'];
            $segments[] = ['start' => $rule->closesAtMinutes(), 'end' => 1440, 'kind' => 'tutup', 'label' => 'Tutup'];
        }

        foreach ($room->classSchedules as $class) {
            if ($class->weekday === $day->isoWeekday()) {
                $segments[] = ['start' => RoomRule::toMinutes($class->starts_at), 'end' => RoomRule::toMinutes($class->ends_at),
                    'kind' => 'kuliah', 'label' => "Kuliah {$class->label()}"];
            }
        }

        foreach ($room->maintenanceSchedules as $maintenance) {
            $segments[] = ['start' => TimeSlot::minutesWithin($day, $maintenance->starts_at),
                'end' => TimeSlot::minutesWithin($day, $maintenance->ends_at), 'kind' => 'rawat', 'label' => "Perawatan: {$maintenance->note}"];
        }

        foreach ($room->bookings as $booking) {
            if ($booking->isActive()) {
                $segments[] = ['start' => TimeSlot::minutesWithin($day, $booking->starts_at),
                    'end' => TimeSlot::minutesWithin($day, $booking->ends_at), 'kind' => 'booking', 'label' => 'Booking'];
            }
        }

        return array_values(array_filter($segments, fn (array $s) => $s['end'] > $s['start']));
    }

    /**
     * Status per jam selama jam operasional, untuk grid detail ruang (SCR-13).
     *
     * @return list<array{start: int, end: int, availability: Availability}>
     */
    public function hourlyGrid(Room $room, CarbonImmutable $date): array
    {
        $opens = $room->rule?->opensAtMinutes() ?? 7 * 60;
        $closes = $room->rule?->closesAtMinutes() ?? 21 * 60;
        $cells = [];

        for ($minute = $opens; $minute + 60 <= $closes; $minute += 60) {
            $slot = new TimeSlot($date->startOfDay(), $minute, $minute + 60);
            $cells[] = ['start' => $minute, 'end' => $minute + 60, 'availability' => $this->evaluate($room, $slot)];
        }

        return $cells;
    }

    /**
     * Ruang kosong sampai menit ke berapa: awal kegiatan berikutnya atau jam tutup.
     * Pakai hanya bila ruang tersedia pada $fromMinutes.
     */
    public function freeUntil(Room $room, CarbonImmutable $date, int $fromMinutes): int
    {
        $starts = array_map(fn (array $s) => $s['start'], $this->segments($room, $date));
        $later = array_filter($starts, fn (int $start) => $start > $fromMinutes);

        return $later === [] ? 1440 : min($later);
    }

    private function rangeLabel(CarbonImmutable $start, CarbonImmutable $end): string
    {
        return $start->format('H.i').'–'.$end->format('H.i');
    }
}
