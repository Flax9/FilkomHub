<?php

namespace App\Modules\Advisor\Services\Ai;

/**
 * Hasil Model B (jalur karier). source = ai (LR ai-service) atau rule_only (rumpun nilai
 * tertinggi). Field AI diteruskan utuh dari ai-service.
 */
final readonly class CareerPrediction
{
    /**
     * @param  array<string, float>|null  $probabilitas  kode jalur => peluang (null pada rule_only)
     * @param  list<array<string, mixed>>  $faktor  kontribusi fitur (ai) atau rumpun tertinggi (rule_only)
     * @param  array<string, mixed>|null  $jalurKedua  jalur kedua + faktor pembeda (ai)
     * @param  list<array<string, mixed>>  $peringatan  fitur di luar rentang data latih (ai)
     */
    public function __construct(
        public string $source,
        public ?string $modelVersion,
        public string $kelas,
        public string $label,
        public ?array $probabilitas,
        public array $faktor,
        public ?array $jalurKedua,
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
            'source' => $this->source,
            'model_version' => $this->modelVersion,
            'kelas' => $this->kelas,
            'label' => $this->label,
            'probabilitas' => $this->probabilitas,
            'faktor' => $this->faktor,
            'jalur_kedua' => $this->jalurKedua,
            'peringatan' => $this->peringatan,
            'fallback_reason' => $this->fallbackReason,
        ];
    }
}
