<?php

namespace App\Modules\Advisor\Services\Ai;

use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Services\Domain\AcademicCalculator;
use App\Modules\Advisor\Services\Domain\GradeScale;

/**
 * Fitur Model A, risiko studi (12 fitur), identik dengan ai-service/app/features.py
 * risk_features(). Sengaja tidak memakai besaran pemicu early warning (IP semester terakhir,
 * defisit SKS absolut, sisa masa studi). semester_selesai adalah konteks waktu yang dibutuhkan
 * definisi label (DEF-ADV-012). Lihat feature_spec.json untuk definisi tiap fitur.
 */
final class RiskFeatureExtractor
{
    public const MODEL = 'risiko';

    public function __construct(private readonly FeatureSpec $spec) {}

    public function forProfile(AcademicProfile $profile): FeatureVector
    {
        return $this->extract(RawStudent::fromProfile($profile));
    }

    /** @param array{current_semester: int, history: list<array>, portfolio: list<array<string, mixed>>} $student */
    public function extract(array $student): FeatureVector
    {
        $shared = $this->spec->shared();
        $catalog = $this->spec->catalog();
        $current = (int) $student['current_semester'];
        $records = RawStudent::records($student['history'], $catalog);

        $semesterGpa = AcademicCalculator::semesterGpa($records); // dibulatkan 2 desimal, terurut
        $ips = array_values($semesterGpa);
        $graded = array_values(array_filter($records, fn ($r) => GradeScale::point($r->grade) !== null));
        $failed = count(array_filter($graded, fn ($r) => GradeScale::point($r->grade) === 0.0));

        $attempts = [];
        foreach ($records as $r) {
            $attempts[$r->courseCode] = ($attempts[$r->courseCode] ?? 0) + 1;
        }

        $passed = AcademicCalculator::creditsPassed($records);
        $target = min((int) $shared['kurikulum']['min_sks'], (int) $shared['target_sks_per_semester'] * max(0, $current - 1));

        $passedCodes = array_keys(array_filter(
            AcademicCalculator::bestAttempts($records),
            fn ($r) => GradeScale::isPassed($r->grade),
        ));
        $pending = 0;
        foreach ($catalog as $code => $mk) {
            if ($mk['jenis'] === 'wajib' && (int) $mk['semester'] < $current && ! in_array($code, $passedCodes, true)) {
                $pending++;
            }
        }

        $skm = array_sum(array_map(fn ($d) => (int) ($d['poin_skm'] ?? 0), RawStudent::verified($student['portfolio'] ?? [], $this->spec)));
        $last3 = array_slice($ips, -3);

        $drops = [0.0];
        for ($i = 0; $i < count($ips) - 1; $i++) {
            $drops[] = $ips[$i] - $ips[$i + 1];
        }

        $out = [
            'ip_rata_3_terakhir' => $last3 === [] ? 0.0 : array_sum($last3) / count($last3),
            'tren_ip' => self::slope(array_slice($semesterGpa, -4, null, true)),
            'variasi_ip' => self::pstdev($ips),
            'penurunan_ip_terbesar' => max($drops),
            'n_mk_tidak_lulus' => $failed,
            'rasio_mk_tidak_lulus' => $graded === [] ? 0.0 : $failed / count($graded),
            'n_mk_diulang' => count(array_filter($attempts, fn ($n) => $n > 1)),
            'rasio_sks_lulus_target' => $target > 0 ? $passed / $target : 1.0,
            'n_mk_wajib_tertunda' => $pending,
            'rasio_skm' => $skm / (int) $shared['kurikulum']['min_skm'],
            'ipk_kumulatif' => AcademicCalculator::gpa($records),
            // Konteks waktu untuk label hasil studi (semester absolut); DEF-ADV-012.
            'semester_selesai' => max(0, $current - 1),
        ];

        $ordered = [];
        foreach ($this->spec->featureNames(self::MODEL) as $name) {
            $ordered[$name] = $out[$name];
        }

        return new FeatureVector(self::MODEL, $ordered, $this->spec->hash(self::MODEL));
    }

    /** Kemiringan kuadrat terkecil; 0 bila kurang dari 2 titik. @param array<int, float> $points semester => IP */
    private static function slope(array $points): float
    {
        if (count($points) < 2) {
            return 0.0;
        }
        $xs = array_map('floatval', array_keys($points));
        $ys = array_values($points);
        $mx = array_sum($xs) / count($xs);
        $my = array_sum($ys) / count($ys);
        $num = 0.0;
        $den = 0.0;
        foreach ($xs as $i => $x) {
            $num += ($x - $mx) * ($ys[$i] - $my);
            $den += ($x - $mx) ** 2;
        }

        return $den == 0.0 ? 0.0 : $num / $den;
    }

    /** Simpangan baku populasi; 0 bila kurang dari 2 nilai. @param list<float> $values */
    private static function pstdev(array $values): float
    {
        if (count($values) < 2) {
            return 0.0;
        }
        $m = array_sum($values) / count($values);

        return (array_sum(array_map(fn ($v) => ($v - $m) ** 2, $values)) / count($values)) ** 0.5;
    }
}
