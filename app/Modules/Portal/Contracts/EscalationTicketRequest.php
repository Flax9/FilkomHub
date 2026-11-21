<?php

namespace App\Modules\Portal\Contracts;

/**
 * Tiket eskalasi administratif dari Advisor (ADV-F-07). Dibuat hanya setelah
 * mahasiswa memberi persetujuan eksplisit; ringkasan kasus ikut dalam tiket.
 */
final readonly class EscalationTicketRequest
{
    public function __construct(
        public int $studentUserId,
        public string $categoryName,
        public string $title,
        public string $caseSummary,
        public string $consentReference,
    ) {}
}
