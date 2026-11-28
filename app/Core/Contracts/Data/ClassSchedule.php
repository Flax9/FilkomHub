<?php

namespace App\Core\Contracts\Data;

/**
 * Satu slot jadwal kuliah dari sistem akademik (data baca-saja).
 */
final readonly class ClassSchedule
{
    public function __construct(
        public string $roomCode,
        public string $courseCode,
        public string $courseName,
        public string $className,
        public string $startsAt, // "07:00"
        public string $endsAt,   // "08:40"
    ) {}
}
