<?php

namespace App\Modules\Facility\Domain;

/**
 * Status booking. Nama di basis data mengikuti SRS dan state diagram; label tampilan
 * "Diajukan" adalah "Menunggu persetujuan" (keputusan F.7). Kedaluwarsa dan Selesai
 * ditambahkan untuk menyelaraskan SRS, acceptance criteria, dan state diagram.
 */
enum BookingStatus: string
{
    case Diajukan = 'Diajukan';
    case Disetujui = 'Disetujui';
    case Ditolak = 'Ditolak';
    case Dibatalkan = 'Dibatalkan';
    case Kedaluwarsa = 'Kedaluwarsa';
    case Selesai = 'Selesai';

    /** Status yang menempati slot ruang (ikut exclusion constraint). */
    public function holdsSlot(): bool
    {
        return $this === self::Diajukan || $this === self::Disetujui;
    }

    public function label(): string
    {
        return $this === self::Diajukan ? 'Menunggu persetujuan' : $this->value;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
