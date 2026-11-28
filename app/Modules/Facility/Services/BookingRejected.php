<?php

namespace App\Modules\Facility\Services;

use RuntimeException;

/**
 * Pengajuan, perubahan, atau pembatalan booking ditolak karena aturan atau bentrok.
 * Galat berkunci kolom (date, start, end, participants, conflict, booking) untuk ditampilkan inline.
 */
class BookingRejected extends RuntimeException
{
    /** @param  array<string, string>  $errors */
    public function __construct(public readonly array $errors)
    {
        parent::__construct(implode(' ', $errors));
    }

    public function firstMessage(): string
    {
        return (string) (array_values($this->errors)[0] ?? $this->getMessage());
    }
}
