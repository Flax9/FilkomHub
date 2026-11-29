<?php

namespace App\Modules\Facility\Services;

/**
 * Data minimum pengajuan booking (FAC-F-03).
 */
final readonly class BookingRequest
{
    /** @param  list<string>  $needs  kebutuhan fasilitas (opsional) */
    public function __construct(
        public string $title,
        public string $activityType, // Booking::ACTIVITY_AKADEMIK | ACTIVITY_NON_AKADEMIK
        public TimeSlot $slot,
        public int $participants,
        public string $personInCharge,
        public array $needs = [],
        public ?string $note = null,
    ) {}
}
