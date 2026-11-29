<?php

namespace App\Modules\Advisor\Services\Ai;

/**
 * Vektor fitur satu mahasiswa untuk satu model, berurutan sesuai feature_spec.json.
 */
final readonly class FeatureVector
{
    /** @param array<string, int|float> $values nama fitur => nilai, urutan spec */
    public function __construct(
        public string $model,
        public array $values,
        public string $specHash,
    ) {}

    /** @return array<string, int|float> */
    public function toArray(): array
    {
        return $this->values;
    }
}
