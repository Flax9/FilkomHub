<?php

namespace Tests\Modules\Advisor;

use App\Modules\Advisor\Services\Domain\StudyPlanValidator;
use PHPUnit\Framework\TestCase;

/**
 * Validasi rencana studi tanpa database (ADV-F-04, ADV-AC-09.1 s.d. 09.3).
 */
class StudyPlanValidatorTest extends TestCase
{
    private function validator(): StudyPlanValidator
    {
        $catalog = [
            'DP' => ['name' => 'Dasar Pemrograman', 'credits' => 4, 'prerequisites' => []],
            'SD' => ['name' => 'Struktur Data', 'credits' => 4, 'prerequisites' => ['DP']],
            'ML' => ['name' => 'Pembelajaran Mesin', 'credits' => 3, 'prerequisites' => ['KA']],
            'KA' => ['name' => 'Kecerdasan Artifisial', 'credits' => 3, 'prerequisites' => []],
            'P1' => ['name' => 'Pilihan 1', 'credits' => 3, 'prerequisites' => []],
            'P2' => ['name' => 'Pilihan 2', 'credits' => 3, 'prerequisites' => []],
            'P3' => ['name' => 'Pilihan 3', 'credits' => 3, 'prerequisites' => []],
            'P4' => ['name' => 'Pilihan 4', 'credits' => 3, 'prerequisites' => []],
            'P5' => ['name' => 'Pilihan 5', 'credits' => 3, 'prerequisites' => []],
            'P6' => ['name' => 'Pilihan 6', 'credits' => 3, 'prerequisites' => []],
            'P7' => ['name' => 'Pilihan 7', 'credits' => 3, 'prerequisites' => []],
        ];

        return new StudyPlanValidator(
            $catalog,
            ['DP' => 'A', 'KA' => 'E'],
            [
                ['min_ip' => 3.0, 'max_credits' => 24],
                ['min_ip' => 2.5, 'max_credits' => 21],
                ['min_ip' => 2.0, 'max_credits' => 18],
                ['min_ip' => 0.0, 'max_credits' => 15],
            ],
        );
    }

    public function test_batas_sks_mengikuti_rentang_ip(): void
    {
        $v = $this->validator();

        $this->assertSame(24, $v->creditLimitFor(3.5));
        $this->assertSame(21, $v->creditLimitFor(2.75));
        $this->assertSame(18, $v->creditLimitFor(2.0));
        $this->assertSame(15, $v->creditLimitFor(1.2));
    }

    public function test_melebihi_batas_sks_ditandai_beserta_batasnya(): void
    {
        // ADV-AC-09.1: batas 21 SKS untuk IP 2,75; rencana 25 SKS.
        $result = $this->validator()->validate(['SD', 'P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7'], 2.75);

        $this->assertSame(25, $result->totalCredits);
        $this->assertFalse($result->passes());
        $this->assertSame(StudyPlanValidator::RULE_CREDIT_LIMIT, $result->planLevel()[0]->rule);
        $this->assertStringContainsString('batas 21 SKS', $result->planLevel()[0]->message);
    }

    public function test_prasyarat_belum_lulus_ditandai_dengan_nama_prasyarat(): void
    {
        // ADV-AC-09.2: ML butuh KA, sedangkan KA bernilai E.
        $result = $this->validator()->validate(['ML'], 3.5);

        $issues = $result->forCourse('ML');
        $this->assertCount(1, $issues);
        $this->assertSame(StudyPlanValidator::RULE_PREREQUISITE, $issues[0]->rule);
        $this->assertStringContainsString('Kecerdasan Artifisial (KA)', $issues[0]->message);
    }

    public function test_mata_kuliah_sudah_lulus_dengan_baik_tidak_boleh_diambil_lagi(): void
    {
        $result = $this->validator()->validate(['DP'], 3.5);

        $this->assertSame(StudyPlanValidator::RULE_ALREADY_PASSED, $result->forCourse('DP')[0]->rule);
    }

    public function test_mengulang_nilai_e_diperbolehkan(): void
    {
        $this->assertTrue($this->validator()->validate(['KA'], 3.5)->passes());
    }

    public function test_mata_kuliah_di_luar_kurikulum_ditolak(): void
    {
        $result = $this->validator()->validate(['XX999'], 3.5);

        $this->assertSame(StudyPlanValidator::RULE_NOT_IN_CURRICULUM, $result->violations[0]->rule);
    }

    public function test_rencana_yang_memenuhi_aturan_lolos(): void
    {
        // ADV-AC-09.3
        $result = $this->validator()->validate(['SD', 'P1', 'P2'], 3.0);

        $this->assertTrue($result->passes());
        $this->assertSame(10, $result->totalCredits);
    }
}
