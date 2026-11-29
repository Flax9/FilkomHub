<?php

namespace Tests\Modules\Facility;

use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

/**
 * Kunci penjadwal (DEF-05). `withoutOverlapping()` tanpa angka memasang kunci 24 jam; bila proses
 * penjadwal mati di tengah perintah, kunci tertinggal dan perintah dilewati sampai 24 jam.
 * Masa kunci dibatasi agar penjadwal pulih sendiri (TC-DEF05-01 s.d. 04).
 */
class SchedulerLockTest extends TestCase
{
    public function test_kunci_kedaluwarsa_pengajuan_berlaku_5_menit(): void // TC-DEF05-01
    {
        $event = $this->event('facility:expire-bookings');

        $this->assertTrue($event->withoutOverlapping);
        $this->assertSame(5, $event->expiresAt);
    }

    public function test_kunci_pengingat_berlaku_5_menit(): void // TC-DEF05-02
    {
        $event = $this->event('facility:send-reminders');

        $this->assertTrue($event->withoutOverlapping);
        $this->assertSame(5, $event->expiresAt);
    }

    public function test_kunci_sinkronisasi_jadwal_kuliah_berlaku_30_menit(): void // TC-DEF05-03
    {
        $event = $this->event('facility:sync-class-schedules');

        $this->assertTrue($event->withoutOverlapping);
        $this->assertSame(30, $event->expiresAt);
    }

    public function test_kunci_yang_tertinggal_lepas_sendiri_setelah_5_menit(): void // TC-DEF05-04
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-30 10:00'));
        $event = $this->event('facility:expire-bookings');

        // Proses penjadwal mati di tengah perintah: kunci terpasang dan tidak pernah dilepas.
        $this->assertTrue($event->mutex->create($event));

        $this->travelTo(CarbonImmutable::parse('2026-11-30 10:04'));
        $this->assertFalse($event->mutex->create($event), 'Selama kunci berlaku, perintah tetap tidak boleh jalan ganda');

        $this->travelTo(CarbonImmutable::parse('2026-11-30 10:05:01'));
        $this->assertTrue($event->mutex->create($event), 'Setelah 5 menit kunci basi dan perintah jalan lagi');

        $event->mutex->forget($event);
    }

    private function event(string $command): Event
    {
        $events = array_values(array_filter(
            $this->app->make(Schedule::class)->events(),
            fn (Event $e) => str_contains((string) $e->command, $command),
        ));
        $this->assertCount(1, $events, "Jadwal {$command} harus terdaftar tepat sekali");

        return $events[0];
    }
}
