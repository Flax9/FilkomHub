<?php

namespace App\Modules\Advisor\Services\Ai;

/**
 * Lapisan AI modul Advisor (ADV-F-05, ADV-F-06) di balik adapter dengan feature flag
 * (ADV-NF-07): saat AI mati atau gagal, pemanggil tetap mendapat hasil berbasis aturan
 * (source = rule_only) beserta fallback_reason, sehingga fitur lain tetap berjalan.
 *
 * Implementasi: HttpAIAdapter (ai-service, dengan fallback) dan RuleOnlyAIAdapter (aturan).
 */
interface AIAdapter
{
    public const SOURCE_AI = 'ai';

    public const SOURCE_RULE_ONLY = 'rule_only';

    /** Model B, jalur karier, satu mahasiswa (interaktif; ADV-NF-01 <= 5 detik). */
    public function predictCareer(FeatureVector $features): CareerPrediction;

    /**
     * Model A, risiko studi, banyak mahasiswa sekaligus (batch setelah sinkron).
     *
     * @param  list<RiskRequestItem>  $items
     * @return list<RiskPrediction> urutan sama dengan $items
     */
    public function predictRisk(array $items): array;
}
