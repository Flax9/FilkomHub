<?php

namespace App\Modules\Advisor\Services\Domain;

/** Hasil validasi rencana studi. */
final readonly class PlanValidation
{
    /** @param list<PlanViolation> $violations */
    public function __construct(
        public array $violations,
        public int $totalCredits,
        public int $creditLimit,
    ) {}

    public function passes(): bool
    {
        return $this->violations === [];
    }

    /** @return list<PlanViolation> */
    public function forCourse(string $code): array
    {
        return array_values(array_filter($this->violations, fn (PlanViolation $v) => $v->courseCode === $code));
    }

    /** @return list<PlanViolation> */
    public function planLevel(): array
    {
        return array_values(array_filter($this->violations, fn (PlanViolation $v) => $v->courseCode === null));
    }
}
