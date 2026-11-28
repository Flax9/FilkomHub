<?php

namespace App\Modules\Advisor\Services;

use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\StudyRiskPrediction;
use App\Modules\Advisor\Services\Ai\AIAdapter;
use App\Modules\Advisor\Services\Ai\FallbackReason;
use App\Modules\Advisor\Services\Ai\RawStudent;
use App\Modules\Advisor\Services\Ai\RiskFeatureExtractor;
use App\Modules\Advisor\Services\Ai\RiskPrediction;
use App\Modules\Advisor\Services\Ai\RiskRequestItem;

/**
 * Prediksi risiko studi Model A setelah sinkron akademik berhasil (C-3 T8, rencana B.6).
 *
 * - Fitur dan konteks dihitung RiskFeatureExtractor dari salinan data akademik.
 * - AIAdapter: HttpAIAdapter (ai-service, batch per advisor.ai.batch_size) dengan fallback
 *   rule_only yang memakai aturan konsistensi label yang sama.
 * - Upsert per (profil, semester); TIDAK mengirim NotificationRequested (pelengkap early warning).
 * - Audit: satu baris risiko.ringkasan per sinkron (recordSummary), bukan per mahasiswa.
 */
class RiskPredictionService
{
    public function __construct(
        private readonly AIAdapter $ai,
        private readonly RiskFeatureExtractor $extractor,
    ) {}

    /**
     * @param  iterable<AcademicProfile>  $profiles
     * @return array{diperiksa: int, tingkat: array<string, int>, sumber: array<string, int>, fallback: array<string, int>, model_version: list<string>}
     */
    public function predict(iterable $profiles): array
    {
        $byId = [];
        $items = [];
        foreach ($profiles as $profile) {
            $raw = RawStudent::fromProfile($profile);
            $byId[(string) $profile->id] = $profile;
            $items[] = new RiskRequestItem((string) $profile->id, $this->extractor->extract($raw), $this->extractor->context($raw));
        }

        $outcome = ['diperiksa' => 0, 'tingkat' => [], 'sumber' => [], 'fallback' => [], 'model_version' => []];
        if ($items === []) {
            return $outcome;
        }

        $features = array_column(array_map(fn (RiskRequestItem $i) => ['id' => $i->id, 'f' => $i->features->values, 'c' => $i->context], $items), null, 'id');

        foreach ($this->ai->predictRisk($items) as $p) {
            $this->store($byId[$p->id], $p, $features[$p->id]['f'], $features[$p->id]['c']);
            $outcome['diperiksa']++;
            $outcome['tingkat'][$p->tingkat] = ($outcome['tingkat'][$p->tingkat] ?? 0) + 1;
            $outcome['sumber'][$p->source] = ($outcome['sumber'][$p->source] ?? 0) + 1;
            if ($code = FallbackReason::code($p->fallbackReason)) {
                $outcome['fallback'][$code] = ($outcome['fallback'][$code] ?? 0) + 1;
            }
            if ($p->modelVersion && ! in_array($p->modelVersion, $outcome['model_version'], true)) {
                $outcome['model_version'][] = $p->modelVersion;
            }
        }

        return $outcome;
    }

    /**
     * Satu baris audit per sinkron.
     *
     * @param  array<string, mixed>  $outcome
     * @param  array<string, int>  $syncSummary
     */
    public function recordSummary(array $outcome, array $syncSummary): void
    {
        AuditLog::record(null, 'risiko.ringkasan', 'risk_prediction', null, null, $outcome + ['sinkron' => $syncSummary]);
    }

    /**
     * @param  array<string, int|float>  $features
     * @param  array<string, int>  $context
     */
    private function store(AcademicProfile $profile, RiskPrediction $p, array $features, array $context): void
    {
        StudyRiskPrediction::query()->updateOrCreate(
            ['profile_id' => $profile->id, 'semester' => $profile->current_semester],
            [
                'student_id' => $profile->student_id,
                'source' => $p->source,
                'model_version' => $p->modelVersion,
                'level' => $p->tingkat,
                'probabilities' => $p->probabilitas,
                'decision_path' => $p->jalurKeputusan,
                'adjustment' => $p->penyesuaian,
                'warnings' => $p->peringatan,
                'features' => $features,
                'context' => $context,
                'fallback_code' => FallbackReason::code($p->fallbackReason),
                'fallback_detail' => FallbackReason::detail($p->fallbackReason),
                'predicted_at' => now(),
            ],
        );
    }
}
