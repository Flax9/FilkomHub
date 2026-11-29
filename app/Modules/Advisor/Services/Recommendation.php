<?php

namespace App\Modules\Advisor\Services;

use App\Modules\Advisor\Services\Ai\CareerPrediction;

/**
 * Hasil mesin rekomendasi (C-3 T9) untuk satu mahasiswa: jalur karier, skill gap, dan mata kuliah
 * pilihan yang sudah divalidasi terhadap draf rencana studi. Objek data, tanpa logika bisnis.
 */
final readonly class Recommendation
{
    /**
     * @param  list<array{kode: string, label: string, peluang: ?float, persen: ?int}>  $paths  semua jalur, urut peluang menurun (ai) atau hanya jalur aturan (rule_only)
     * @param  list<string>  $factors  maks. 3 kalimat faktor
     * @param  list<array{rumpun: string, label: string, nilai: float, target: float, gap: float, ada_nilai: bool}>  $gaps
     * @param  array{rumpun: string, label: string, nilai: float, target: float, gap: float, ada_nilai: bool}|null  $largestGap
     * @param  list<array{code: string, name: string, credits: int, cluster: string, cluster_label: string, reason: string, valid: bool, issues: list<string>, in_plan: bool}>  $courses
     */
    public function __construct(
        public CareerPrediction $career,
        public array $paths,
        public bool $showSecond,
        public array $factors,
        public string $targetPath,
        public string $targetLabel,
        public array $gaps,
        public ?array $largestGap,
        public array $courses,
        public ?string $planStatus,
        public bool $planEditable,
    ) {}

    public function confidence(): ?float
    {
        return $this->career->probabilitas[$this->career->kelas] ?? null;
    }

    /** @return array{kode: string, label: string, peluang: ?float, persen: ?int}|null */
    public function secondPath(): ?array
    {
        return $this->showSecond ? ($this->paths[1] ?? null) : null;
    }
}
