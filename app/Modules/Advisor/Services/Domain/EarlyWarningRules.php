<?php

namespace App\Modules\Advisor\Services\Domain;

/**
 * Aturan early warning akademik (ADV-F-12, ADV-AC-11.1), murni tanpa database.
 *
 * - ip_rendah: IP semester terakhir yang nilainya sudah keluar < ip_semester_min.
 * - sks_tertinggal: target = min(min_credits, target_sks_per_semester × semester selesai),
 *   semester selesai = semester berjalan − 1; tertinggal = max(0, target − SKS lulus) ≥ sks_tertinggal.
 * - masa_studi: sisa = max_semesters − semester berjalan ≤ sisa_semester DAN SKS lulus belum
 *   mencapai min_credits. Syarat kedua adalah klarifikasi requirement oleh pemilik ADV agar
 *   mahasiswa yang tinggal wisuda tidak mendapat peringatan (lihat HANDOFF.md).
 */
final class EarlyWarningRules
{
    public const IP_RENDAH = 'ip_rendah';

    public const SKS_TERTINGGAL = 'sks_tertinggal';

    public const MASA_STUDI = 'masa_studi';

    public const TYPES = [self::IP_RENDAH, self::SKS_TERTINGGAL, self::MASA_STUDI];

    /**
     * @param  array<int, float>  $semesterGpa  IP per semester (hasil AcademicCalculator::semesterGpa)
     * @param  array{ip_semester_min: float|int, sks_tertinggal: int, sisa_semester: int}  $thresholds
     * @return array<string, array<string, int|float>> jenis yang terpenuhi => data dasar
     */
    public static function evaluate(
        int $currentSemester,
        array $semesterGpa,
        int $creditsPassed,
        int $minCredits,
        int $maxSemesters,
        int $targetPerSemester,
        array $thresholds,
    ): array {
        $findings = [];

        // IP semester terakhir yang nilainya sudah keluar.
        if ($semesterGpa !== []) {
            ksort($semesterGpa);
            $lastSemester = (int) array_key_last($semesterGpa);
            $lastGpa = (float) $semesterGpa[$lastSemester];
            $minGpa = (float) $thresholds['ip_semester_min'];

            if ($lastGpa < $minGpa) {
                $findings[self::IP_RENDAH] = ['semester' => $lastSemester, 'ip' => $lastGpa, 'ambang' => $minGpa];
            }
        }

        // SKS tertinggal dari rencana kurikulum.
        $semestersDone = max(0, $currentSemester - 1);
        $target = min($minCredits, $targetPerSemester * $semestersDone);
        $behind = max(0, $target - $creditsPassed);
        if ($behind >= (int) $thresholds['sks_tertinggal']) {
            $findings[self::SKS_TERTINGGAL] = [
                'sks_lulus' => $creditsPassed,
                'target' => $target,
                'semester_selesai' => $semestersDone,
                'target_per_semester' => $targetPerSemester,
                'tertinggal' => $behind,
                'ambang' => (int) $thresholds['sks_tertinggal'],
            ];
        }

        // Sisa masa studi, hanya bila syarat SKS lulus belum terpenuhi.
        $remaining = max(0, $maxSemesters - $currentSemester);
        if ($remaining <= (int) $thresholds['sisa_semester'] && $creditsPassed < $minCredits) {
            $findings[self::MASA_STUDI] = [
                'semester_berjalan' => $currentSemester,
                'maks_semester' => $maxSemesters,
                'sisa' => $remaining,
                'ambang' => (int) $thresholds['sisa_semester'],
                'sks_lulus' => $creditsPassed,
                'sks_minimal' => $minCredits,
            ];
        }

        return $findings;
    }
}
