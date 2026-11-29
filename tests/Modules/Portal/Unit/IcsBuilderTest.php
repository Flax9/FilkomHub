<?php

namespace Tests\Modules\Portal\Unit;

use App\Modules\Portal\Domain\IcsBuilder;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class IcsBuilderTest extends TestCase
{
    public function test_membuat_ics_event_reguler_sesuai_rfc_5545(): void
    {
        $builder = new IcsBuilder;
        $start = CarbonImmutable::parse('2026-12-03 08:00:00', 'Asia/Jakarta');
        $end = CarbonImmutable::parse('2026-12-03 16:00:00', 'Asia/Jakarta');
        $stamp = CarbonImmutable::parse('2026-11-28 00:00:00', 'UTC');

        $ics = $builder->buildEvent(
            uid: 'ev-4@filkom.ub.ac.id',
            title: 'Seminar Nasional, TI',
            startsAt: $start,
            endsAt: $end,
            isAllDay: false,
            location: 'Aula Gedung F; Lantai 1',
            description: "Baris 1\nBaris 2",
            status: 'Aktif',
            dtStamp: $stamp,
        );

        $this->assertStringContainsString("BEGIN:VCALENDAR\r\n", $ics);
        $this->assertStringContainsString("BEGIN:VEVENT\r\n", $ics);
        $this->assertStringContainsString("DTSTART:20261203T010000Z\r\n", $ics);
        $this->assertStringContainsString("DTEND:20261203T090000Z\r\n", $ics);
        $this->assertStringContainsString("SUMMARY:Seminar Nasional\\, TI\r\n", $ics);
        $this->assertStringContainsString("LOCATION:Aula Gedung F\\; Lantai 1\r\n", $ics);
        $this->assertStringContainsString("DESCRIPTION:Baris 1\\nBaris 2\r\n", $ics);
        $this->assertStringContainsString("STATUS:CONFIRMED\r\n", $ics);
    }

    public function test_membuat_ics_event_sepanjang_hari_dan_status_dibatalkan(): void
    {
        $builder = new IcsBuilder;
        $start = CarbonImmutable::parse('2026-12-24 00:00:00', 'Asia/Jakarta');
        $end = CarbonImmutable::parse('2026-12-24 23:59:59', 'Asia/Jakarta');

        $ics = $builder->buildEvent(
            uid: 'ev-6@filkom.ub.ac.id',
            title: 'Libur Akhir Tahun',
            startsAt: $start,
            endsAt: $end,
            isAllDay: true,
            status: 'Dibatalkan',
        );

        $this->assertStringContainsString("DTSTART;VALUE=DATE:20261224\r\n", $ics);
        $this->assertStringContainsString("DTEND;VALUE=DATE:20261225\r\n", $ics);
        $this->assertStringContainsString("STATUS:CANCELLED\r\n", $ics);
        $this->assertSame('libur-akhir-tahun.ics', $builder->filenameFor('Libur Akhir Tahun!'));
    }
}
