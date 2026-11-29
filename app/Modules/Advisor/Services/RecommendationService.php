<?php

namespace App\Modules\Advisor\Services;

use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\Course;
use App\Modules\Advisor\Models\RecommendationFeedback;
use App\Modules\Advisor\Models\StudyPlan;
use App\Modules\Advisor\Services\Ai\AIAdapter;
use App\Modules\Advisor\Services\Ai\CareerFeatureExtractor;
use App\Modules\Advisor\Services\Ai\CareerPrediction;
use App\Modules\Advisor\Services\Ai\FeatureSpec;
use App\Modules\Advisor\Services\Domain\Cluster;
use App\Modules\Advisor\Services\Domain\GradeScale;
use App\Modules\Advisor\Services\Domain\PlanViolation;
use App\Modules\Advisor\Services\Domain\StudyPlanValidator;
use DomainException;

/**
 * Mesin rekomendasi (C-3 T9, ADV-F-05): jalur karier dari Model B (AIAdapter, fallback aturan),
 * skill gap per rumpun terhadap target jalur, dan maks. 5 mata kuliah pilihan yang menutup gap
 * terbesar, divalidasi dengan StudyPlanValidator terhadap draf rencana studi semester berikutnya.
 *
 * Target jalur = asumsi data sintetis (config advisor.recommendation.targets, lihat HANDOFF.md).
 */
class RecommendationService
{
    public function __construct(
        private readonly AIAdapter $ai,
        private readonly CareerFeatureExtractor $extractor,
        private readonly FeatureSpec $spec,
        private readonly StudyPlanService $plans,
    ) {}

    public function forProfile(AcademicProfile $profile): Recommendation
    {
        $vector = $this->extractor->forProfile($profile);
        $features = $vector->values;
        $career = $this->ai->predictCareer($vector);

        $paths = $this->paths($career);
        $gaps = $this->gaps($features, $career->kelas);
        $positive = array_values(array_filter($gaps, fn ($g) => $g['gap'] > 0));
        usort($positive, fn ($a, $b) => $b['gap'] <=> $a['gap']);

        $plan = $this->draftPlan($profile);

        return new Recommendation(
            career: $career,
            paths: $paths,
            showSecond: $this->showSecond($paths),
            factors: $this->factorSentences($career),
            targetPath: $career->kelas,
            targetLabel: $career->label,
            gaps: $gaps,
            largestGap: $positive[0] ?? null,
            courses: $this->courses($profile, $gaps, $career, $plan),
            planStatus: $plan?->status,
            planEditable: $plan === null || $plan->isEditable(),
        );
    }

    /**
     * Tambah mata kuliah ke draf rencana studi semester berikutnya, setelah validasi ulang.
     *
     * @throws DomainException pesan ramah bila gagal
     */
    /**
     * Penilaian "Membantu"/"Tidak membantu" atas rekomendasi jalur (ADV-AC-03.5, DEF-ADV-024). Satu penilaian
     * per (profil, semester, jalur), boleh diubah; setiap simpan/ubah tercatat di audit. Profil selalu milik
     * pemanggil (komponen memakai auth()->id()), jadi tidak ada penilaian atas nama mahasiswa lain.
     *
     * @throws DomainException nilai tidak dikenal
     */
    public function rate(AcademicProfile $profile, Recommendation $recommendation, string $value): RecommendationFeedback
    {
        if (! array_key_exists($value, RecommendationFeedback::VALUES)) {
            throw new DomainException('Pilihan penilaian tidak dikenal.');
        }

        $feedback = $this->feedbackFor($profile, $recommendation->targetPath) ?? new RecommendationFeedback([
            'profile_id' => $profile->id,
            'student_id' => $profile->student_id,
            'semester' => $profile->current_semester,
            'path' => $recommendation->targetPath,
        ]);
        $old = $feedback->exists ? ['nilai' => $feedback->value, 'sumber' => $feedback->source, 'model_version' => $feedback->model_version] : null;

        $feedback->fill([
            'source' => $recommendation->career->source,
            'model_version' => $recommendation->career->modelVersion,
            'value' => $value,
            'rated_at' => now(),
        ])->save();

        AuditLog::record($profile->student_id, 'rekomendasi.dinilai', 'recommendation_feedback', $feedback->id, $old, [
            'jalur' => $feedback->path, 'semester' => $feedback->semester, 'nilai' => $value,
            'sumber' => $feedback->source, 'model_version' => $feedback->model_version,
        ]);

        return $feedback;
    }

    public function feedbackFor(AcademicProfile $profile, string $path): ?RecommendationFeedback
    {
        return RecommendationFeedback::query()
            ->where('profile_id', $profile->id)
            ->where('semester', $profile->current_semester)
            ->where('path', $path)
            ->first();
    }

    public function addToPlan(AcademicProfile $profile, string $code): StudyPlan
    {
        $course = Course::query()->where('curriculum_id', $profile->curriculum_id)->where('code', $code)->first();
        if ($course === null) {
            throw new DomainException('Mata kuliah tidak ditemukan di kurikulum Anda.');
        }

        $plan = $this->plans->currentPlanFor($profile);
        if (! $plan->isEditable()) {
            throw new DomainException("Rencana studi berstatus {$plan->status} sehingga tidak dapat diubah dari halaman ini.");
        }

        $codes = $plan->courseCodes();
        if (in_array($code, $codes, true)) {
            throw new DomainException("{$course->name} sudah ada di rencana studi.");
        }

        $issues = $this->issuesFor($profile, $codes, $code);
        if ($issues !== []) {
            throw new DomainException("{$course->name} belum dapat ditambahkan: ".implode(' ', $issues));
        }

        return $this->plans->saveDraft($plan, [...$codes, $code]);
    }

    /** @return list<array{kode: string, label: string, peluang: ?float, persen: ?int}> */
    private function paths(CareerPrediction $career): array
    {
        if (! $career->isAi() || $career->probabilitas === null) {
            return [['kode' => $career->kelas, 'label' => $career->label, 'peluang' => null, 'persen' => null]];
        }

        $labels = array_column($this->spec->model('jalur')['kelas'], 'label', 'kode');
        $paths = [];
        foreach ($career->probabilitas as $code => $p) {
            $paths[] = ['kode' => $code, 'label' => $labels[$code] ?? $code, 'peluang' => (float) $p, 'persen' => (int) round($p * 100)];
        }
        usort($paths, fn ($a, $b) => $b['peluang'] <=> $a['peluang']);

        return $paths;
    }

    /** Dua jalur teratas ditampilkan bila selisih < 0,10 atau peluang teratas < 0,50 (mode ai). */
    private function showSecond(array $paths): bool
    {
        if (count($paths) < 2 || $paths[0]['peluang'] === null) {
            return false;
        }
        $cfg = config('advisor.recommendation');

        return ($paths[0]['peluang'] - $paths[1]['peluang']) < $cfg['two_paths_max_gap']
            || $paths[0]['peluang'] < $cfg['two_paths_min_top'];
    }

    /**
     * Maks. 3 kalimat. ai: faktor LR (coef x z) dengan arah z terhadap rata-rata data latih.
     * rule_only: rumpun dengan nilai tertinggi.
     *
     * @return list<string>
     */
    public function factorSentences(CareerPrediction $career): array
    {
        $integers = $this->spec->integerFeatures('jalur');

        return array_map(function (array $f) use ($career, $integers) {
            $value = self::num((float) $f['nilai'], in_array($f['fitur'], $integers, true));
            if (! $career->isAi()) {
                return "{$f['label']} {$value} — rumpun dengan nilai tertinggi Anda";
            }
            if (! isset($f['z'])) {
                return "{$f['label']} {$value}";
            }
            $mean = isset($f['rata_rata_latih']) ? ' ('.self::num((float) $f['rata_rata_latih'], false).')' : '';
            $direction = (float) $f['z'] >= 0 ? 'di atas' : 'di bawah';

            return "{$f['label']} {$value} — {$direction} rata-rata data contoh{$mean}";
        }, array_slice($career->faktor, 0, 3));
    }

    /**
     * Skill gap per rumpun kompetensi: nilai mahasiswa (skala 4) vs target jalur.
     *
     * @param  array<string, int|float>  $features
     * @return list<array{rumpun: string, label: string, nilai: float, target: float, gap: float, ada_nilai: bool}>
     */
    private function gaps(array $features, string $path): array
    {
        $targets = config("advisor.recommendation.targets.{$path}", []);
        $out = [];
        foreach ($this->spec->shared()['rumpun_kompetensi'] as $cluster) {
            $value = (float) ($features["nilai_rumpun_{$cluster}"] ?? 0.0);
            $target = (float) ($targets[$cluster] ?? 0.0);
            $out[] = [
                'rumpun' => $cluster,
                'label' => Cluster::label($cluster),
                'nilai' => round($value, 2),
                'target' => $target,
                'gap' => round(max(0.0, $target - $value), 2),
                'ada_nilai' => $value > 0.0,
            ];
        }

        return $out;
    }

    /**
     * Mata kuliah pilihan yang belum lulus (>= C), tidak sedang diambil, dan 100% lolos StudyPlanValidator
     * terhadap draf (ADV-AC-03.3); MK yang sudah di draf ditandai "Sudah di rencana". Urutan (DEF-ADV-017):
     * rumpun dengan target tertinggi untuk jalur ini lebih dahulu, lalu gap terbesar, semester anjuran, kode.
     * Mode cadangan: alasan tanpa angka skill gap (SCR-21b, DEF-ADV-023).
     *
     * @return list<array{code: string, name: string, credits: int, cluster: string, cluster_label: string, reason: string, valid: bool, issues: list<string>, in_plan: bool}>
     */
    private function courses(AcademicProfile $profile, array $gaps, CareerPrediction $career, ?StudyPlan $plan): array
    {
        $gapBy = array_column($gaps, null, 'rumpun');
        $histories = $profile->courseHistories()->get();
        $inProgress = $histories->whereNull('grade')->pluck('course_code')->all();
        $minPoint = GradeScale::point(StudyPlanValidator::MIN_GRADE_NO_RETAKE);
        $passed = $histories->whereNotNull('grade')
            ->filter(fn ($h) => GradeScale::point($h->grade) >= $minPoint)
            ->pluck('course_code')->all();
        $planCodes = $plan?->courseCodes() ?? [];

        $candidates = Course::query()
            ->where('curriculum_id', $profile->curriculum_id)
            ->where('type', Course::TYPE_PILIHAN)
            ->get()
            ->reject(fn (Course $c) => in_array($c->code, $passed, true) || in_array($c->code, $inProgress, true))
            ->filter(fn (Course $c) => isset($gapBy[$c->cluster]))
            ->map(function (Course $c) use ($profile, $planCodes, $gapBy, $career) {
                $g = $gapBy[$c->cluster];
                // MK yang sudah ada di draf tetap tampil ("Sudah di rencana"), tanpa validasi tambahan.
                $inPlan = in_array($c->code, $planCodes, true);
                $issues = $inPlan ? [] : $this->issuesFor($profile, $planCodes, $c->code);

                return [
                    'code' => $c->code,
                    'name' => $c->name,
                    'credits' => (int) $c->credits,
                    'cluster' => $c->cluster,
                    'cluster_label' => Cluster::label($c->cluster),
                    'target' => $g['target'],
                    'gap' => $g['gap'],
                    'semester' => (int) $c->recommended_semester,
                    'reason' => $this->reason($career, $g),
                    'valid' => $issues === [],
                    'issues' => $issues,
                    'in_plan' => $inPlan,
                ];
            })
            ->filter(fn (array $c) => $c['valid'])
            ->sort(fn ($a, $b) => [$b['target'], $b['gap'], $a['semester'], $a['code']] <=> [$a['target'], $a['gap'], $b['semester'], $b['code']])
            ->take((int) config('advisor.recommendation.max_courses', 5))
            ->values()
            ->all();

        return array_map(function (array $c) {
            unset($c['target'], $c['gap'], $c['semester']);

            return $c;
        }, $candidates);
    }

    /** @param array{label: string, nilai: float, target: float, gap: float} $g */
    private function reason(CareerPrediction $career, array $g): string
    {
        if (! $career->isAi()) {
            return "Memperkuat rumpun {$g['label']} untuk jalur {$career->label}";
        }

        return $g['gap'] > 0
            ? sprintf('Menutup gap %s (%s dari target %s)', $g['label'], self::num($g['nilai'], false), self::num($g['target'], false))
            : sprintf('Rumpun %s penting untuk jalur %s (target %s)', $g['label'], $career->label, self::num($g['target'], false));
    }

    /**
     * Pelanggaran bila $code ditambahkan ke draf: pelanggaran milik MK itu + tingkat rencana (batas SKS).
     *
     * @param  list<string>  $planCodes
     * @return list<string>
     */
    private function issuesFor(AcademicProfile $profile, array $planCodes, string $code): array
    {
        $validation = $this->plans->validator($profile)->validate([...$planCodes, $code], $this->plans->previousIp($profile));

        return array_values(array_map(
            fn (PlanViolation $v) => $v->message,
            [...$validation->forCourse($code), ...$validation->planLevel()],
        ));
    }

    /** Draf rencana semester berikutnya bila sudah ada (tidak dibuat hanya karena membuka halaman). */
    private function draftPlan(AcademicProfile $profile): ?StudyPlan
    {
        return StudyPlan::query()->with('items')
            ->where('student_id', $profile->student_id)
            ->where('target_semester', $profile->current_semester + 1)
            ->first();
    }

    private static function num(float $v, bool $integer): string
    {
        return $integer ? number_format($v, 0, ',', '.') : number_format($v, 2, ',', '.');
    }
}
