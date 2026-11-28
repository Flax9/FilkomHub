<?php

namespace App\Core\Contracts;

use App\Core\Contracts\Data\RoomSnapshot;
use Carbon\CarbonImmutable;

/**
 * Ringkasan publik ketersediaan ruang "hari ini" untuk panel halaman masuk (prototipe revisi 3).
 * Hanya data agregat tanpa identitas pemesan, aman tampil sebelum login.
 *
 * Implementasi: App\Modules\Facility\Services\RoomSnapshotService.
 */
interface RoomSnapshotProvider
{
    public function snapshot(CarbonImmutable $now): RoomSnapshot;
}
