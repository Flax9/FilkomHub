<?php

namespace Tests\Modules\Portal\Unit;

use App\Modules\Portal\Domain\GoogleCalendarUrlBuilder;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class GoogleCalendarUrlBuilderTest extends TestCase
{
    public function test_membuat_tautan_google_calendar_untuk_event_reguler(): void
    {
        $builder = new GoogleCalendarUrlBuilder;
        $start = CarbonImmutable::parse('2026-12-03 08:00:00', 'Asia/Jakarta');
        $end = CarbonImmutable::parse('2026-12-03 16:00:00', 'Asia/Jakarta');

        $url = $builder->build(
            title: 'Seminar Nasional TI',
            startsAt: $start,
            endsAt: $end,
            isAllDay: false,
            location: 'Aula Gedung F',
            description: 'Terbuka untuk mahasiswa FILKOM',
        );

        $this->assertStringStartsWith('https://calendar.google.com/calendar/render?', $url);
        $this->assertStringContainsString('action=TEMPLATE', $url);
        $this->assertStringContainsString('text=Seminar%20Nasional%20TI', $url);
        $this->assertStringContainsString('dates=20261203T010000Z%2F20261203T090000Z', $url);
        $this->assertStringContainsString('location=Aula%20Gedung%20F', $url);
        $this->assertStringContainsString('details=Terbuka%20untuk%20mahasiswa%20FILKOM', $url);
    }

    public function test_membuat_tautan_google_calendar_untuk_event_sepanjang_hari(): void
    {
        $builder = new GoogleCalendarUrlBuilder;
        $start = CarbonImmutable::parse('2026-12-24 00:00:00', 'Asia/Jakarta');
        $end = CarbonImmutable::parse('2026-12-24 23:59:59', 'Asia/Jakarta');

        $url = $builder->build(
            title: 'Libur Akhir Tahun',
            startsAt: $start,
            endsAt: $end,
            isAllDay: true,
        );

        $this->assertStringContainsString('dates=20261224%2F20261225', $url);
        $this->assertStringNotContainsString('location=', $url);
        $this->assertStringNotContainsString('details=', $url);
    }
}
