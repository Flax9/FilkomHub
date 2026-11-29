<?php

namespace App\Core\Contracts\Data;

/**
 * Ketersediaan ruang pada jam sekarang (lihat RoomSnapshotProvider).
 * Bila tidak ada ruang kosong, field ruang unggulan bernilai null.
 */
final readonly class RoomSnapshot
{
    /**
     * @param  list<array{start: int, end: int, kind: string, label: string}>  $segments  garis waktu ruang unggulan (menit sejak 00:00)
     */
    public function __construct(
        public int $freeCount,           // ruang kosong pada jendela waktu
        public int $totalRooms,          // ruang aktif yang bisa dibooking
        public string $windowLabel,      // mis. "13.00–14.00"
        public ?string $roomCode = null, // ruang unggulan yang kosong sekarang, mis. "F2.3"
        public ?string $roomName = null,
        public ?int $roomFloor = null,
        public ?string $freeUntil = null, // "15.00": kosong sampai kegiatan berikutnya atau jam tutup
        public array $segments = [],
        public ?int $pickStart = null,
        public ?int $pickEnd = null,
    ) {}
}
