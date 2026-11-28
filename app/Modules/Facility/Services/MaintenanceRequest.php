<?php

namespace App\Modules\Facility\Services;

use Carbon\CarbonImmutable;

/**
 * Permintaan jadwal perawatan (FAC-F-14): rentang waktu kejadian pertama, keterangan, dan pengulangan.
 */
final readonly class MaintenanceRequest
{
    public const MAX_OCCURRENCES = 26; // pengulangan mingguan paling lama sekitar satu semester

    public function __construct(
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public string $note,
        public bool $weekly = false,
        public ?CarbonImmutable $until = null, // tanggal terakhir pengulangan (inklusif)
    ) {}

    /**
     * Semua kejadian: satu untuk perawatan sekali, atau tiap minggu sampai $until.
     *
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    public function occurrences(): array
    {
        $occurrences = [[$this->startsAt, $this->endsAt]];
        if (! $this->weekly || $this->until === null) {
            return $occurrences;
        }

        for ($week = 1; $week < self::MAX_OCCURRENCES; $week++) {
            $start = $this->startsAt->addWeeks($week);
            if ($start->startOfDay()->greaterThan($this->until->startOfDay())) {
                break;
            }
            $occurrences[] = [$start, $this->endsAt->addWeeks($week)];
        }

        return $occurrences;
    }
}
