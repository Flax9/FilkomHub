<?php

namespace Tests\Modules\Advisor;

use App\Modules\Advisor\Services\Domain\EarlyWarningRules as R;
use PHPUnit\Framework\TestCase;

/**
 * Aturan early warning tanpa database (ADV-F-12, ADV-AC-11.1), termasuk nilai batas.
 * Ambang bawaan seeder: IP semester < 2,00; tertinggal >= 12 SKS; sisa <= 2 semester.
 */
class EarlyWarningRulesTest extends TestCase
{
    private const T = ['ip_semester_min' => 2.0, 'sks_tertinggal' => 12, 'sisa_semester' => 2];

    /** @param array<int, float> $gpa */
    private static function check(int $semester, array $gpa, int $credits, int $min = 144, int $max = 14, int $target = 18, array $t = self::T): array
    {
        return R::evaluate($semester, $gpa, $credits, $min, $max, $target, $t);
    }

    public function test_ip_semester_terakhir_di_bawah_ambang_memicu(): void
    {
        $f = self::check(5, [1 => 3.2, 2 => 3.0, 3 => 2.5, 4 => 1.99], 72);

        $this->assertSame([R::IP_RENDAH], array_keys($f));
        $this->assertSame(['semester' => 4, 'ip' => 1.99, 'ambang' => 2.0], $f[R::IP_RENDAH]);
    }

    public function test_ip_tepat_di_ambang_tidak_memicu_dan_yang_dipakai_semester_terakhir(): void
    {
        $this->assertArrayNotHasKey(R::IP_RENDAH, self::check(5, [1 => 1.0, 2 => 1.5, 3 => 2.5, 4 => 2.0], 72));
        // Urutan kunci tidak berpengaruh: semester terbesar yang dipakai.
        $this->assertArrayHasKey(R::IP_RENDAH, self::check(5, [4 => 1.5, 1 => 3.5], 72));
    }

    public function test_tanpa_nilai_semester_tidak_ada_ip_rendah(): void
    {
        $this->assertArrayNotHasKey(R::IP_RENDAH, self::check(1, [], 0));
    }

    public function test_sks_tertinggal_memakai_target_per_semester_dan_nilai_batas(): void
    {
        // Semester 5 berjalan -> 4 semester selesai -> target 72.
        $f = self::check(5, [4 => 3.0], 60);
        $this->assertSame(['sks_lulus' => 60, 'target' => 72, 'semester_selesai' => 4, 'target_per_semester' => 18, 'tertinggal' => 12, 'ambang' => 12], $f[R::SKS_TERTINGGAL]);

        $this->assertArrayNotHasKey(R::SKS_TERTINGGAL, self::check(5, [4 => 3.0], 61)); // tertinggal 11
    }

    public function test_target_sks_dibatasi_syarat_lulus(): void
    {
        // Data Rani: semester 9, 125 SKS -> target min(144, 18 x 8) = 144, tertinggal 19.
        $f = self::check(9, [8 => 3.5], 125);
        $this->assertSame(144, $f[R::SKS_TERTINGGAL]['target']);
        $this->assertSame(19, $f[R::SKS_TERTINGGAL]['tertinggal']);

        // Semester 14 dengan 144 SKS tidak tertinggal walau 18 x 13 = 234.
        $this->assertArrayNotHasKey(R::SKS_TERTINGGAL, self::check(14, [13 => 3.0], 144));
    }

    public function test_masa_studi_nilai_batas_sisa_semester(): void
    {
        $this->assertArrayHasKey(R::MASA_STUDI, self::check(12, [11 => 3.0], 140));     // sisa 2
        $this->assertArrayNotHasKey(R::MASA_STUDI, self::check(11, [10 => 3.0], 140));  // sisa 3
        $this->assertSame(['semester_berjalan' => 13, 'maks_semester' => 14, 'sisa' => 1, 'ambang' => 2, 'sks_lulus' => 140, 'sks_minimal' => 144],
            self::check(13, [12 => 3.0], 140)[R::MASA_STUDI]);
    }

    /** Klarifikasi requirement oleh pemilik ADV: masa_studi hanya bila SKS lulus belum lengkap. */
    public function test_masa_studi_tidak_memicu_bila_sks_sudah_lengkap(): void
    {
        $this->assertSame([], self::check(13, [12 => 3.0], 144));
    }

    public function test_ambang_diambil_dari_parameter(): void
    {
        $strict = ['ip_semester_min' => 3.6, 'sks_tertinggal' => 30, 'sisa_semester' => 5];

        $f = self::check(9, [8 => 3.5], 125, t: $strict);
        $this->assertSame([R::IP_RENDAH, R::MASA_STUDI], array_keys($f)); // 3,5 < 3,6; sisa 5 <= 5; tertinggal 19 < 30
    }
}
