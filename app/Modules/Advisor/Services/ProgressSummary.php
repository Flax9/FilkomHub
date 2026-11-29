<?php

namespace App\Modules\Advisor\Services;

use Carbon\CarbonInterface;

/**
 * Ringkasan kemajuan studi untuk dasbor (ADV-F-03). Objek data, tanpa logika.
 */
final readonly class ProgressSummary
{
    /**
     * @param  array<int, float>  $semesterGpa  IP per semester
     * @param  list<array{code: string, name: string, credits: int, semester: int, in_progress: bool}>  $outstandingMandatory
     */
    public function __construct(
        public string $nim,
        public string $prodi,
        public int $currentSemester,
        public float $ipk,
        public int $creditsPassed,
        public int $minCredits,
        public int $skmVerified,
        public int $minSkm,
        public int $pendingDocuments,
        public array $semesterGpa,
        public array $outstandingMandatory,
        public ?CarbonInterface $syncedAt,
        public bool $academicSystemAvailable,
    ) {}

    public function creditsRemaining(): int
    {
        return max(0, $this->minCredits - $this->creditsPassed);
    }

    public function skmRemaining(): int
    {
        return max(0, $this->minSkm - $this->skmVerified);
    }

    public function creditsPercent(): int
    {
        return $this->minCredits === 0 ? 100 : (int) min(100, round($this->creditsPassed / $this->minCredits * 100));
    }

    public function skmPercent(): int
    {
        return $this->minSkm === 0 ? 100 : (int) min(100, round($this->skmVerified / $this->minSkm * 100));
    }

    /** Semua syarat kelulusan terpenuhi (ADV-AC-02.4). */
    public function meetsGraduationRequirements(): bool
    {
        return $this->creditsRemaining() === 0 && $this->skmRemaining() === 0 && $this->outstandingMandatory === [];
    }
}
