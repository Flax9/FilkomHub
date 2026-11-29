<?php

namespace App\Modules\Portal\Domain;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Pembentuk struktur kisi kalender mingguan dan bulanan (Senin–Minggu) untuk POR-F-09.
 */
final class CalendarGridBuilder
{
    private const DAY_NAMES = [
        1 => 'Sen',
        2 => 'Sel',
        3 => 'Rab',
        4 => 'Kam',
        5 => 'Jum',
        6 => 'Sab',
        7 => 'Min',
    ];

    /**
     * @return list<list<array{date: string, day: int, in_month: bool, is_today: bool}>>
     */
    public function monthWeeks(CarbonInterface $month, ?CarbonInterface $today = null): array
    {
        $todayStr = ($today ?? CarbonImmutable::now())->format('Y-m-d');
        $monthStart = $month->toImmutable()->startOfMonth();
        $monthEnd = $month->toImmutable()->endOfMonth();

        $cursor = $monthStart->startOfWeek(CarbonInterface::MONDAY);
        $gridEnd = $monthEnd->endOfWeek(CarbonInterface::SUNDAY);

        $weeks = [];
        $currentWeek = [];

        while ($cursor->lessThanOrEqualTo($gridEnd)) {
            $dateStr = $cursor->format('Y-m-d');
            $currentWeek[] = [
                'date' => $dateStr,
                'day' => $cursor->day,
                'in_month' => $cursor->month === $month->month && $cursor->year === $month->year,
                'is_today' => $dateStr === $todayStr,
            ];

            if (count($currentWeek) === 7) {
                $weeks[] = $currentWeek;
                $currentWeek = [];
            }

            $cursor = $cursor->addDay();
        }

        return $weeks;
    }

    /**
     * @return list<array{date: string, day: int, label: string, is_today: bool}>
     */
    public function weekDays(CarbonInterface $anchor, ?CarbonInterface $today = null): array
    {
        $todayStr = ($today ?? CarbonImmutable::now())->format('Y-m-d');
        $cursor = $anchor->toImmutable()->startOfWeek(CarbonInterface::MONDAY);
        $days = [];

        for ($i = 0; $i < 7; $i++) {
            $dateStr = $cursor->format('Y-m-d');
            $days[] = [
                'date' => $dateStr,
                'day' => $cursor->day,
                'label' => self::DAY_NAMES[$cursor->dayOfWeekIso].' '.$cursor->format('d/m'),
                'is_today' => $dateStr === $todayStr,
            ];
            $cursor = $cursor->addDay();
        }

        return $days;
    }
}
