<?php

namespace App\Core\Contracts\Data;

use Carbon\CarbonImmutable;

final readonly class UpcomingEvent
{
    public function __construct(
        public string $title,
        public string $place,
        public CarbonImmutable $date,
    ) {}
}
