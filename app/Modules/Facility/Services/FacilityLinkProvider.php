<?php

namespace App\Modules\Facility\Services;

use App\Core\Contracts\FacilityLinks;
use App\Modules\Facility\Models\Room;

/**
 * Implementasi kontrak tautan formulir Facility untuk Portal (FAC-F-20).
 * Kode ruang yang tidak dikenal diabaikan agar pengguna tetap sampai ke formulir.
 */
class FacilityLinkProvider implements FacilityLinks
{
    public function bookingForm(?string $roomCode = null, ?string $source = null): string
    {
        $room = $this->knownRoom($roomCode);

        return $room === null
            ? route('facility.rooms.index', array_filter(['asal' => $source]))
            : route('facility.rooms.book', array_filter(['ruang' => $room, 'asal' => $source]));
    }

    public function damageReportForm(?string $roomCode = null, ?string $source = null): string
    {
        return route('facility.damage.index', array_filter(['ruang' => $this->knownRoom($roomCode), 'asal' => $source]));
    }

    private function knownRoom(?string $roomCode): ?string
    {
        $code = $roomCode === null ? '' : strtoupper(trim($roomCode));

        return $code !== '' && Room::query()->where('code', $code)->exists() ? $code : null;
    }
}
