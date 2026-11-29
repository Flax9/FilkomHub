<?php

namespace App\Modules\Facility\Services;

/**
 * Data ruang dan aturannya dari formulir kelola ruang (FAC-F-09). Kode hanya dipakai saat membuat.
 */
final readonly class RoomData
{
    /** @param  list<string>  $facilities */
    public function __construct(
        public string $code,
        public string $name,
        public string $type,
        public string $building,
        public int $capacity,
        public bool $requiresApproval,
        public string $opensAt,      // "07:00"
        public string $closesAt,     // "21:00"
        public int $maxDurationMinutes,
        public int $leadDays,
        public array $facilities = [],
    ) {}

    /** Lantai dari kode ruang FILKOM: F2.3 -> 2. */
    public function floor(): int
    {
        return preg_match('/^[A-Z](\d+)\./i', trim($this->code), $m) ? (int) $m[1] : 1;
    }

    /** @return array<string, mixed> */
    public function roomAttributes(): array
    {
        return [
            'name' => $this->name, 'type' => $this->type, 'building' => $this->building,
            'capacity' => $this->capacity, 'requires_approval' => $this->requiresApproval,
        ];
    }

    /** @return array<string, mixed> */
    public function ruleAttributes(): array
    {
        return [
            'opens_at' => $this->opensAt, 'closes_at' => $this->closesAt,
            'max_duration_minutes' => $this->maxDurationMinutes, 'lead_days' => $this->leadDays,
        ];
    }
}
