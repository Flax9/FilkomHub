<?php

namespace Tests\Modules\Advisor;

use App\Core\Contracts\Data\CourseRecord;
use App\Modules\Advisor\Services\Domain\AcademicCalculator;
use App\Modules\Advisor\Services\Domain\GradeScale;
use PHPUnit\Framework\TestCase;

/**
 * Unit test aturan bisnis murni (tanpa database): IPK, IP semester, SKS lulus.
 */
class AcademicCalculatorTest extends TestCase
{
    /** @return list<CourseRecord> */
    private function records(): array
    {
        return [
            new CourseRecord('MK1', 'Dasar Pemrograman', 4, 1, 'A'),   // 16
            new CourseRecord('MK2', 'Kalkulus', 3, 1, 'E'),            // 0, diulang
            new CourseRecord('MK3', 'Statistika', 3, 2, 'B'),          // 9
            new CourseRecord('MK2', 'Kalkulus', 3, 2, 'C+'),           // 7,5 (terbaik)
            new CourseRecord('MK4', 'Skripsi', 6, 3, null),            // sedang berjalan
        ];
    }

    public function test_nilai_huruf_ke_bobot_dan_kelulusan(): void
    {
        $this->assertSame(3.5, GradeScale::point('B+'));
        $this->assertNull(GradeScale::point(null));
        $this->assertTrue(GradeScale::isPassed('D'));
        $this->assertFalse(GradeScale::isPassed('E'));
        $this->assertFalse(GradeScale::isPassed(null));
    }

    public function test_mata_kuliah_diulang_memakai_nilai_terbaik(): void
    {
        $best = AcademicCalculator::bestAttempts($this->records());

        $this->assertSame('C+', $best['MK2']->grade);
        $this->assertArrayNotHasKey('MK4', $best, 'MK tanpa nilai tidak ikut dihitung');
    }

    public function test_ipk_dari_pengambilan_terbaik(): void
    {
        // (16 + 9 + 7,5) / (4 + 3 + 3) = 3,25
        $this->assertSame(3.25, AcademicCalculator::gpa($this->records()));
    }

    public function test_sks_lulus_tidak_menghitung_e_dan_mk_berjalan(): void
    {
        $this->assertSame(10, AcademicCalculator::creditsPassed($this->records()));
    }

    public function test_ip_semester_menghitung_semua_pengambilan_di_semester_itu(): void
    {
        $ips = AcademicCalculator::semesterGpa($this->records());

        $this->assertSame([1, 2], array_keys($ips));
        $this->assertSame(2.29, $ips[1]); // 16 / 7
        $this->assertSame(2.75, $ips[2]); // (9 + 7,5) / 6
    }

    public function test_riwayat_kosong_menghasilkan_nol(): void
    {
        $this->assertSame(0.0, AcademicCalculator::gpa([]));
        $this->assertSame(0, AcademicCalculator::creditsPassed([]));
    }
}
