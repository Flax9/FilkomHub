<?php

namespace App\Modules\Portal\Domain;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Aturan transisi status tiket, batas waktu buka kembali (<= 7 hari),
 * dan aturan pemberian rating (POR-F-20, POR-F-23, POR-F-33).
 */
final class TicketStatePolicy
{
    public const REOPEN_WINDOW_DAYS = 7;

    public function canTransition(string $from, string $to): bool
    {
        return match ($from) {
            'Diajukan' => $to === 'Diproses',
            'Diproses' => $to === 'Selesai',
            default => false,
        };
    }

    public function canReopen(string $status, ?CarbonInterface $resolvedAt, ?CarbonInterface $now = null): bool
    {
        if ($status !== 'Selesai' || $resolvedAt === null) {
            return false;
        }

        $ref = $now ?? CarbonImmutable::now();

        return $ref->lessThanOrEqualTo($resolvedAt->toImmutable()->addDays(self::REOPEN_WINDOW_DAYS));
    }

    public function canRate(string $status, bool $alreadyRated): bool
    {
        return $status === 'Selesai' && ! $alreadyRated;
    }
}
