<?php

namespace App\Modules\Advisor\Application\Ports;

/**
 * Hasil klasifikasi sederhana (bukan penalaran tingkat tinggi). Rasionalisasi
 * berasal dari aturan dan fitur masukan yang dipakai (ADV-F-06).
 */
final readonly class AiClassification
{
    /**
     * @param  array<string, mixed>  $features  fitur masukan yang dipakai (ditampilkan sebagai "data dasar")
     */
    public function __construct(
        public string $label,
        public float $confidence,
        public string $method,
        public array $features,
    ) {}
}
