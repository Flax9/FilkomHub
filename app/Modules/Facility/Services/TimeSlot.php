<?php

namespace App\Modules\Facility\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Rentang waktu pada satu tanggal, mis. 23 Nov 2026 13.00–15.00.
 */
final readonly class TimeSlot
{
    public function __construct(
        public CarbonImmutable $date,  // awal hari (00:00)
        public int $startMinutes,      // menit sejak 00:00
        public int $endMinutes,
    ) {
        if ($endMinutes <= $startMinutes) {
            throw new InvalidArgumentException('Waktu selesai harus setelah waktu mulai.');
        }
    }

    /** @param  string  $date  "2026-11-23", $start/$end "13:00" */
    public static function fromStrings(string $date, string $start, string $end): self
    {
        return new self(
            CarbonImmutable::parse($date)->startOfDay(),
            self::toMinutes($start),
            self::toMinutes($end),
        );
    }

    public function start(): CarbonImmutable
    {
        return $this->date->addMinutes($this->startMinutes);
    }

    public function end(): CarbonImmutable
    {
        return $this->date->addMinutes($this->endMinutes);
    }

    public function durationMinutes(): int
    {
        return $this->endMinutes - $this->startMinutes;
    }

    /** "13.00–15.00" */
    public function label(): string
    {
        return self::format($this->startMinutes).'–'.self::format($this->endMinutes);
    }

    public static function toMinutes(string $time): int
    {
        if (! preg_match('/^(\d{1,2})[:.](\d{2})/', $time, $match)) {
            throw new InvalidArgumentException("Format jam tidak dikenal: {$time}");
        }

        return (int) $match[1] * 60 + (int) $match[2];
    }

    /** 780 -> "13.00" (format jam Indonesia) */
    public static function format(int $minutes): string
    {
        return sprintf('%02d.%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /** Menit sejak awal $day untuk sebuah waktu, dibatasi ke rentang hari itu (0..1440). */
    public static function minutesWithin(CarbonImmutable $day, CarbonImmutable $moment): int
    {
        $minutes = (int) round($day->diffInMinutes($moment, false));

        return max(0, min(1440, $minutes));
    }
}
