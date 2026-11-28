<?php

namespace App\Modules\Advisor\Services\Ai;

/**
 * Satu mahasiswa untuk prediksi risiko: fitur Model A + konteks aturan konsistensi label
 * (BUKAN fitur model; RiskFeatureExtractor::context()).
 */
final readonly class RiskRequestItem
{
    /** @param array{semester_berjalan: int, sks_lulus: int, sks_berjalan: int} $context */
    public function __construct(
        public string $id,
        public FeatureVector $features,
        public array $context,
    ) {}
}
