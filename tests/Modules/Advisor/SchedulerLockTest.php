<?php

namespace Tests\Modules\Advisor;

use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

/**
 * Kunci penjadwal `advisor:sync-akademik` (A-1, pola DEF-05 FAC). `withoutOverlapping()` tanpa angka
 * memasang kunci 24 jam; bila penjadwal mati di tengah sinkron, sinkron berikutnya terlewat.
 * Masa kunci dibatasi 60 menit agar penjadwal pulih sendiri.
 */
class SchedulerLockTest extends TestCase
{
    private const COMMAND = 'advisor:sync-akademik';

    public function test_kunci_sinkron_akademik_berlaku_60_menit(): void
    {
        $event = $this->event();

        $this->assertTrue($event->withoutOverlapping);
        $this->assertSame(60, $event->expiresAt);
        $this->assertSame('0 2 * * *', $event->expression);
    }

    public function test_kunci_sinkron_yang_tertinggal_lepas_sendiri_setelah_60_menit(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 02:00'));
        $event = $this->event();

        // Penjadwal mati di tengah sinkron: kunci terpasang dan tidak pernah dilepas.
        $this->assertTrue($event->mutex->create($event));

        $this->travelTo(CarbonImmutable::parse('2026-11-30 02:59'));
        $this->assertFalse($event->mutex->create($event), 'Selama kunci berlaku, sinkron tidak boleh jalan ganda');

        $this->travelTo(CarbonImmutable::parse('2026-11-30 03:00:01'));
        $this->assertTrue($event->mutex->create($event), 'Setelah 60 menit kunci basi dan sinkron bisa jalan lagi');

        $event->mutex->forget($event);
    }

    private function event(): Event
    {
        $events = array_values(array_filter(
            $this->app->make(Schedule::class)->events(),
            fn (Event $e) => str_contains((string) $e->command, self::COMMAND),
        ));
        $this->assertCount(1, $events, 'Jadwal '.self::COMMAND.' harus terdaftar tepat sekali');

        return $events[0];
    }
}
