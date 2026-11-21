<?php

namespace App\Modules\Advisor\Application\Ports;

/**
 * Port lapisan AI (Bagian E §3.5). Hanya mengklasifikasikan kelas skill gap dan
 * tingkat risiko studi. Bisa dimatikan (ADV-NF-07): saat mati atau gagal, dipakai
 * RuleOnlyAIAdapter dan fitur lain tetap berjalan.
 */
interface AIAdapter
{
    public function isAiActive(): bool;

    /** @param  array<string, float|int>  $features */
    public function classifySkillGap(array $features): AiClassification;

    /** @param  array<string, float|int>  $features */
    public function classifyStudyRisk(array $features): AiClassification;
}
