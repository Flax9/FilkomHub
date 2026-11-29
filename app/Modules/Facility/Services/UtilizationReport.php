<?php

namespace App\Modules\Facility\Services;

use Carbon\CarbonImmutable;

/**
 * Hasil laporan utilisasi (FAC-F-15). Hanya agregat per ruang dan unit, tanpa identitas pemesan (FAC-AC-10.4).
 * Semua durasi dalam menit.
 */
final readonly class UtilizationReport
{
    /**
     * @param  list<array{code: string, name: string, unit: string, unit_label: string, capacity: int, active: bool,
     *                    available: int, class: int, booking: int, used: int, bookings: int, utilization: ?float}>  $rows
     * @param  array<string, array{unit_label: string, available: int, class: int, booking: int, used: int, bookings: int, utilization: ?float}>  $unitTotals
     * @param  array{available: int, class: int, booking: int, used: int, bookings: int, utilization: ?float}  $total
     */
    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public ?string $unit,
        public array $rows,
        public array $unitTotals,
        public array $total,
    ) {}

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    /** 750 menit -> "12,5" (jam, desimal koma) */
    public static function hours(int $minutes): string
    {
        return number_format($minutes / 60, 1, ',', '.');
    }

    /** 14.795 -> "14,8%"; null (tidak ada jam tersedia) -> "–" */
    public static function percent(?float $value): string
    {
        return $value === null ? '–' : number_format($value, 1, ',', '.').'%';
    }

    public static function ratio(int $used, int $available): ?float
    {
        return $available > 0 ? round($used / $available * 100, 1) : null;
    }
}
