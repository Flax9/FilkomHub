<?php

namespace Tests\Modules\Facility;

use App\Modules\Facility\Services\MinuteIntervals;
use PHPUnit\Framework\TestCase;

/**
 * Unit test operasi rentang menit untuk laporan utilisasi. Tanpa database.
 */
class MinuteIntervalsTest extends TestCase
{
    public function test_normalize_menggabungkan_rentang_yang_beririsan_dan_bersambung(): void
    {
        $this->assertSame([[60, 180], [200, 300]], MinuteIntervals::normalize([[120, 180], [60, 130], [200, 250], [250, 300], [400, 400]]));
    }

    public function test_panjang_tidak_menghitung_irisan_dua_kali(): void
    {
        $this->assertSame(180, MinuteIntervals::length([[600, 750], [720, 780]])); // 10.00–12.30 + 12.00–13.00
    }

    public function test_irisan(): void
    {
        $this->assertSame([[720, 750]], MinuteIntervals::intersect([[600, 750]], [[720, 780]]));
        $this->assertSame([], MinuteIntervals::intersect([[600, 700]], [[700, 800]]));
    }

    public function test_pengurangan_membelah_rentang(): void
    {
        // Jam operasional 07.00–21.00 dikurangi perawatan 13.00–16.00.
        $this->assertSame([[420, 780], [960, 1260]], MinuteIntervals::subtract([[420, 1260]], [[780, 960]]));
        $this->assertSame([], MinuteIntervals::subtract([[420, 600]], [[0, 1440]]));
    }
}
