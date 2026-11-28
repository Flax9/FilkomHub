<?php

namespace Tests\Modules\Portal\Unit;

use App\Modules\Portal\Domain\CalendarGridBuilder;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class CalendarGridBuilderTest extends TestCase
{
    public function test_membentuk_kisi_bulanan_senin_sampai_minggu(): void
    {
        $builder = new CalendarGridBuilder;
        $month = CarbonImmutable::parse('2026-11-15');
        $weeks = $builder->monthWeeks($month, CarbonImmutable::parse('2026-11-28'));

        $this->assertGreaterThanOrEqual(5, count($weeks));
        foreach ($weeks as $week) {
            $this->assertCount(7, $week);
        }

        $flat = array_merge(...$weeks);
        $todayCells = array_values(array_filter($flat, fn (array $cell) => $cell['is_today']));
        $this->assertCount(1, $todayCells);
        $this->assertSame('2026-11-28', $todayCells[0]['date']);
    }

    public function test_membentuk_kisi_mingguan_tujuh_hari(): void
    {
        $builder = new CalendarGridBuilder;
        $days = $builder->weekDays(CarbonImmutable::parse('2026-11-28'), CarbonImmutable::parse('2026-11-28'));

        $this->assertCount(7, $days);
        $this->assertSame('2026-11-23', $days[0]['date']);
        $this->assertSame('2026-11-29', $days[6]['date']);
        $this->assertTrue($days[5]['is_today']);
    }
}
