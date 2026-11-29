<?php

namespace App\Modules\Advisor\Services\Ai;

use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Services\Domain\AcademicCalculator;
use App\Modules\Advisor\Services\Domain\GradeScale;

/**
 * Fitur Model B, jalur karier (14 fitur), identik dengan ai-service/app/features.py
 * career_features(). Paritas diuji dengan tests/fixtures/feature_parity.json.
 */
final class CareerFeatureExtractor
{
    public const MODEL = 'jalur';

    public function __construct(private readonly FeatureSpec $spec) {}

    public function forProfile(AcademicProfile $profile): FeatureVector
    {
        return $this->extract(RawStudent::fromProfile($profile));
    }

    /** @param array{current_semester: int, history: list<array>, portfolio: list<array<string, mixed>>} $student */
    public function extract(array $student): FeatureVector
    {
        $catalog = $this->spec->catalog();
        $records = RawStudent::records($student['history'], $catalog);
        $best = AcademicCalculator::bestAttempts($records);
        $docs = RawStudent::verified($student['portfolio'] ?? [], $this->spec);
        $levels = $this->spec->shared()['poin_tingkat_prestasi'];
        $clusters = $this->spec->shared()['rumpun_kompetensi'];

        $out = [];
        foreach ($clusters as $k) {
            $credits = 0;
            $weighted = 0.0;
            foreach ($best as $code => $record) {
                if ($catalog[$code]['rumpun'] === $k) {
                    $credits += $record->credits;
                    $weighted += $record->credits * GradeScale::point($record->grade);
                }
            }
            $out["nilai_rumpun_{$k}"] = $credits === 0 ? 0.0 : $weighted / $credits; // tidak dibulatkan
        }
        foreach ($clusters as $k) {
            $out["n_sertifikat_{$k}"] = count(array_filter($docs, fn ($d) => $d['kategori'] === 'sertifikat' && ($d['rumpun'] ?? null) === $k));
        }
        $out['skor_prestasi'] = array_sum(array_map(
            fn ($d) => $levels[$d['tingkat'] ?? ''] ?? 0,
            array_filter($docs, fn ($d) => $d['kategori'] === 'prestasi'),
        ));
        $out['n_workshop_seminar'] = count(array_filter($docs, fn ($d) => $d['kategori'] === 'workshop_seminar'));
        $out['skm_total'] = array_sum(array_map(fn ($d) => (int) ($d['poin_skm'] ?? 0), $docs));
        $out['ipk_kumulatif'] = AcademicCalculator::gpa($records);

        return $this->vector($out);
    }

    /** @param array<string, int|float> $out */
    private function vector(array $out): FeatureVector
    {
        $ordered = [];
        foreach ($this->spec->featureNames(self::MODEL) as $name) {
            $ordered[$name] = $out[$name];
        }

        return new FeatureVector(self::MODEL, $ordered, $this->spec->hash(self::MODEL));
    }
}
