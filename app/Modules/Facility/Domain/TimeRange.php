<?php

namespace App\Modules\Facility\Domain;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Rentang waktu setengah terbuka [mulai, selesai), sama dengan tstzrange '[)'
 * pada exclusion constraint bookings. Booking 10.00-12.00 dan 12.00-13.00 tidak bentrok.
 */
final readonly class TimeRange
{
    public function __construct(
        public DateTimeImmutable $start,
        public DateTimeImmutable $end,
    ) {
        if ($end <= $start) {
            throw new InvalidArgumentException('Waktu selesai harus setelah waktu mulai.');
        }
    }

    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $other->start < $this->end;
    }

    public function minutes(): int
    {
        return intdiv($this->end->getTimestamp() - $this->start->getTimestamp(), 60);
    }
}
