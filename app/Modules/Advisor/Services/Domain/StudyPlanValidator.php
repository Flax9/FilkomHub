<?php

namespace App\Modules\Advisor\Services\Domain;

/**
 * Validasi rencana studi terhadap regulasi aktif (ADV-F-04): batas SKS menurut IP,
 * prasyarat, dan struktur kurikulum. Aturan bisnis murni, tanpa database.
 *
 * Dipakai juga untuk menyaring rekomendasi mata kuliah (ADV-F-05) pada Sprint C.
 */
final class StudyPlanValidator
{
    public const RULE_CREDIT_LIMIT = 'batas_sks';

    public const RULE_PREREQUISITE = 'prasyarat';

    public const RULE_ALREADY_PASSED = 'sudah_lulus';

    public const RULE_NOT_IN_CURRICULUM = 'tidak_di_kurikulum';

    /** Nilai minimal agar mata kuliah dianggap tidak perlu diulang. */
    public const MIN_GRADE_NO_RETAKE = 'C';

    /**
     * @param  array<string, array{name: string, credits: int, prerequisites: list<string>}>  $catalog  kode => data MK kurikulum
     * @param  array<string, string>  $bestGrades  kode => nilai terbaik yang sudah keluar
     * @param  list<array{min_ip: float|int, max_credits: int}>  $creditLimits  tabel batas SKS
     */
    public function __construct(
        private readonly array $catalog,
        private readonly array $bestGrades,
        private readonly array $creditLimits,
    ) {}

    /** Batas SKS untuk IP semester sebelumnya: baris dengan min_ip tertinggi yang terpenuhi. */
    public function creditLimitFor(float $previousIp): int
    {
        $rows = $this->creditLimits;
        usort($rows, fn ($a, $b) => $b['min_ip'] <=> $a['min_ip']);

        foreach ($rows as $row) {
            if ($previousIp >= $row['min_ip']) {
                return (int) $row['max_credits'];
            }
        }

        return 0;
    }

    /**
     * @param  list<string>  $courseCodes
     */
    public function validate(array $courseCodes, float $previousIp): PlanValidation
    {
        $violations = [];
        $total = 0;
        $limit = $this->creditLimitFor($previousIp);

        foreach (array_unique($courseCodes) as $code) {
            $course = $this->catalog[$code] ?? null;

            if ($course === null) {
                $violations[] = new PlanViolation(self::RULE_NOT_IN_CURRICULUM, $code, "Mata kuliah {$code} tidak ada di kurikulum Anda.");

                continue;
            }

            $total += $course['credits'];

            $grade = $this->bestGrades[$code] ?? null;
            if ($grade !== null && GradeScale::point($grade) >= GradeScale::point(self::MIN_GRADE_NO_RETAKE)) {
                $violations[] = new PlanViolation(
                    self::RULE_ALREADY_PASSED, $code,
                    "{$course['name']} sudah lulus dengan nilai {$grade}; mengulang hanya untuk nilai di bawah ".self::MIN_GRADE_NO_RETAKE.'.',
                );
            }

            foreach ($course['prerequisites'] as $prerequisite) {
                if (! GradeScale::isPassed($this->bestGrades[$prerequisite] ?? null)) {
                    $name = $this->catalog[$prerequisite]['name'] ?? $prerequisite;
                    $violations[] = new PlanViolation(
                        self::RULE_PREREQUISITE, $code,
                        "{$course['name']} membutuhkan prasyarat {$name} ({$prerequisite}) yang belum lulus.",
                    );
                }
            }
        }

        if ($total > $limit) {
            $ip = number_format($previousIp, 2, ',', '.');
            $violations[] = new PlanViolation(
                self::RULE_CREDIT_LIMIT, null,
                "Total {$total} SKS melebihi batas {$limit} SKS untuk IP semester sebelumnya {$ip}.",
            );
        }

        return new PlanValidation($violations, $total, $limit);
    }
}
