<?php

namespace App\Modules\Advisor\Infrastructure\AI;

use App\Modules\Advisor\Application\Ports\AIAdapter;
use App\Modules\Advisor\Application\Ports\AiClassification;

/**
 * Pengganti berbasis aturan saat lapisan AI dimatikan (ADV-AC-03.4).
 * Aturan sengaja sederhana dan dapat dijelaskan; keyakinan tetap 1.0 karena
 * hasilnya deterministik.
 */
final class RuleOnlyAIAdapter implements AIAdapter
{
    public function isAiActive(): bool
    {
        return false;
    }

    public function classifySkillGap(array $features): AiClassification
    {
        $avg = (float) ($features['rata_nilai_mk_inti'] ?? 0);
        $label = match (true) {
            $avg >= 3.5 => 'rendah',
            $avg >= 2.75 => 'sedang',
            default => 'tinggi',
        };

        return new AiClassification($label, 1.0, 'aturan', $features);
    }

    public function classifyStudyRisk(array $features): AiClassification
    {
        $ipk = (float) ($features['ipk'] ?? 0);
        $tertinggal = (int) ($features['sks_tertinggal'] ?? 0);
        $label = match (true) {
            $ipk < 2.0 || $tertinggal >= 12 => 'tinggi',
            $ipk < 2.75 || $tertinggal >= 6 => 'sedang',
            default => 'rendah',
        };

        return new AiClassification($label, 1.0, 'aturan', $features);
    }
}
