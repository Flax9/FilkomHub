<?php

namespace App\Modules\Advisor\Services\Ai;

/**
 * Hasil Model A (risiko studi) = model + aturan konsistensi label. source = ai (pohon
 * ai-service) atau rule_only (aturan B.4 + aturan konsistensi label yang sama).
 */
final readonly class RiskPrediction
{
    /**
     * @param  array<string, float>|null  $probabilitas  setelah aturan konsistensi (null pada rule_only)
     * @param  list<array<string, mixed>>  $jalurKeputusan  jalur pohon (ai) atau kondisi aturan yang terpenuhi (rule_only)
     * @param  array<string, mixed>|null  $penyesuaian  aturan konsistensi label yang diterapkan (null bila tidak)
     * @param  list<array<string, mixed>>  $peringatan  fitur di luar rentang data latih (ai)
     */
    public function __construct(
        public string $id,
        public string $source,
        public ?string $modelVersion,
        public string $tingkat,
        public string $label,
        public ?array $probabilitas,
        public array $jalurKeputusan,
        public ?array $penyesuaian,
        public array $peringatan,
        public ?string $fallbackReason,
    ) {}

    public function isAi(): bool
    {
        return $this->source === AIAdapter::SOURCE_AI;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'source' => $this->source,
            'model_version' => $this->modelVersion,
            'tingkat' => $this->tingkat,
            'label' => $this->label,
            'probabilitas' => $this->probabilitas,
            'jalur_keputusan' => $this->jalurKeputusan,
            'penyesuaian' => $this->penyesuaian,
            'peringatan' => $this->peringatan,
            'fallback_reason' => $this->fallbackReason,
        ];
    }
}
