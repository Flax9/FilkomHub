<?php

namespace App\Modules\Advisor\Services\Domain;

/** Satu pelanggaran aturan pada rencana studi, beserta aturan yang dilanggar. */
final readonly class PlanViolation
{
    public function __construct(
        public string $rule,
        public ?string $courseCode, // null untuk pelanggaran tingkat rencana (mis. batas SKS)
        public string $message,
    ) {}
}
