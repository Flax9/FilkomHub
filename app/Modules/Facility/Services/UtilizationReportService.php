<?php

namespace App\Modules\Facility\Services;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\ClassSchedule;
use App\Modules\Facility\Models\MaintenanceSchedule;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Models\RoomRule;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Laporan utilisasi per ruang, unit, dan periode (FAC-F-15; FAC-AC-10.1 s.d. 10.4; KD-08, KD-10).
 *
 * Per ruang per hari (semua hari, termasuk Sabtu-Minggu):
 * - jam tersedia  = jam operasional dikurangi jadwal perawatan;
 * - jam kuliah    = jadwal kuliah di dalam jam tersedia;
 * - jam booking   = booking Disetujui di dalam jam tersedia;
 * - jam terpakai  = gabungan kuliah dan booking (irisan tidak dihitung dua kali);
 * - utilisasi     = jam terpakai / jam tersedia.
 * Jumlah booking = booking Disetujui yang mulai di dalam periode.
 *
 * Admin fasilitas hanya melihat unitnya; pimpinan melihat semua unit atau memilih satu unit (AC-10.2).
 */
class UtilizationReportService
{
    public const MAX_DAYS = 366;

    /** @throws AuthorizationException */
    public function report(User $viewer, CarbonImmutable $from, CarbonImmutable $to, ?string $unit = null): UtilizationReport
    {
        $from = $from->startOfDay();
        $to = $to->startOfDay();
        $unit = $this->scopeUnit($viewer, $unit);

        $periodStart = $from;
        $periodEnd = $to->addDay();

        $rooms = Room::query()
            ->with([
                'rule',
                'classSchedules',
                'maintenanceSchedules' => fn (HasMany $q) => $q->where('starts_at', '<', $periodEnd)->where('ends_at', '>', $periodStart),
                'bookings' => fn (HasMany $q) => $q->where('status', Booking::STATUS_DISETUJUI)
                    ->where('starts_at', '<', $periodEnd)->where('ends_at', '>', $periodStart),
            ])
            ->when($unit !== null, fn ($q) => $q->where('unit', $unit))
            ->orderBy('unit')->orderBy('code')
            ->get();

        $rows = [];
        foreach ($rooms as $room) {
            $rows[] = $this->roomRow($room, $from, $to);
        }

        $unitTotals = [];
        foreach ($rows as $row) {
            $unitTotals[$row['unit']] ??= ['unit_label' => $row['unit_label'], 'available' => 0, 'class' => 0, 'booking' => 0, 'used' => 0, 'bookings' => 0, 'utilization' => null];
            foreach (['available', 'class', 'booking', 'used', 'bookings'] as $key) {
                $unitTotals[$row['unit']][$key] += $row[$key];
            }
        }
        foreach ($unitTotals as $key => $totals) {
            $unitTotals[$key]['utilization'] = UtilizationReport::ratio($totals['used'], $totals['available']);
        }

        $total = ['available' => 0, 'class' => 0, 'booking' => 0, 'used' => 0, 'bookings' => 0];
        foreach ($rows as $row) {
            foreach (array_keys($total) as $key) {
                $total[$key] += $row[$key];
            }
        }
        $total['utilization'] = UtilizationReport::ratio($total['used'], $total['available']);

        return new UtilizationReport($from, $to, $unit, $rows, $unitTotals, $total);
    }

    /**
     * Unit yang boleh dilihat: admin dipaksa ke unitnya, pimpinan bebas (null = semua unit).
     *
     * @throws AuthorizationException
     */
    public function scopeUnit(User $viewer, ?string $requested): ?string
    {
        if ($viewer->hasRole(Role::PIMPINAN)) {
            return $requested !== null && $requested !== '' ? $requested : null;
        }

        if ($viewer->hasRole(Role::ADMIN_FASILITAS) && $viewer->unit !== null) {
            return $viewer->unit;
        }

        throw new AuthorizationException('Laporan utilisasi hanya untuk admin fasilitas dan pimpinan fakultas.');
    }

    /** @return array{code: string, name: string, unit: string, unit_label: string, capacity: int, active: bool, available: int, class: int, booking: int, used: int, bookings: int, utilization: ?float} */
    private function roomRow(Room $room, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $opens = $room->rule?->opensAtMinutes() ?? 7 * 60;
        $closes = $room->rule?->closesAtMinutes() ?? 21 * 60;
        $sum = ['available' => 0, 'class' => 0, 'booking' => 0, 'used' => 0];

        for ($day = $from; $day->lessThanOrEqualTo($to); $day = $day->addDay()) {
            $maintenance = $room->maintenanceSchedules
                ->map(fn (MaintenanceSchedule $m) => $this->clip($day, $m->starts_at, $m->ends_at))->filter()->values()->all();
            $available = MinuteIntervals::subtract([[$opens, $closes]], $maintenance);

            $classes = $room->classSchedules
                ->filter(fn (ClassSchedule $c) => $c->weekday === $day->isoWeekday())
                ->map(fn (ClassSchedule $c) => [RoomRule::toMinutes($c->starts_at), RoomRule::toMinutes($c->ends_at)])->values()->all();
            $bookings = $room->bookings
                ->map(fn (Booking $b) => $this->clip($day, $b->starts_at, $b->ends_at))->filter()->values()->all();

            $sum['available'] += MinuteIntervals::length($available);
            $sum['class'] += MinuteIntervals::length(MinuteIntervals::intersect($classes, $available));
            $sum['booking'] += MinuteIntervals::length(MinuteIntervals::intersect($bookings, $available));
            $sum['used'] += MinuteIntervals::length(MinuteIntervals::intersect(array_merge($classes, $bookings), $available));
        }

        $periodEnd = $to->addDay();

        return [
            'code' => $room->code,
            'name' => $room->name,
            'unit' => $room->unit,
            'unit_label' => $room->unitLabel(),
            'capacity' => $room->capacity,
            'active' => $room->is_active,
            ...$sum,
            'bookings' => $room->bookings->filter(fn (Booking $b) => $b->starts_at >= $from && $b->starts_at < $periodEnd)->count(),
            'utilization' => UtilizationReport::ratio($sum['used'], $sum['available']),
        ];
    }

    /** @return array{0: int, 1: int}|null bagian rentang waktu yang jatuh pada hari $day, dalam menit */
    private function clip(CarbonImmutable $day, CarbonImmutable $start, CarbonImmutable $end): ?array
    {
        $from = TimeSlot::minutesWithin($day, $start);
        $to = TimeSlot::minutesWithin($day, $end);

        return $to > $from ? [$from, $to] : null;
    }
}
