<?php

namespace App\Modules\Facility\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Booking ruang. Status disimpan "Diajukan", ditampilkan "Menunggu persetujuan" (keputusan F.7).
 * "Selesai" bukan status tersimpan: turunan dari waktu selesai yang sudah lewat (state diagram 6.1).
 *
 * @property int $id
 * @property string $code
 * @property int $room_id
 * @property int $user_id
 * @property string $title
 * @property string $activity_type
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property int $participants
 * @property string $person_in_charge
 * @property string $status
 * @property string|null $rejection_reason
 */
class Booking extends Model
{
    public const STATUS_DIAJUKAN = 'Diajukan';

    public const STATUS_DISETUJUI = 'Disetujui';

    public const STATUS_DITOLAK = 'Ditolak';

    public const STATUS_DIBATALKAN = 'Dibatalkan';

    public const STATUS_KEDALUWARSA = 'Kedaluwarsa';

    /** Status yang menempati ruang (ikut exclusion constraint bookings_no_overlap). */
    public const ACTIVE_STATUSES = [self::STATUS_DIAJUKAN, self::STATUS_DISETUJUI];

    public const ACTIVITY_AKADEMIK = 'akademik';

    public const ACTIVITY_NON_AKADEMIK = 'non_akademik';

    protected $table = 'facility.bookings';

    protected $fillable = [
        'code', 'room_id', 'user_id', 'title', 'activity_type', 'starts_at', 'ends_at',
        'participants', 'person_in_charge', 'needs', 'note', 'status',
        'decided_by', 'decided_at', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'decided_at' => 'immutable_datetime',
            'needs' => 'array',
            'participants' => 'integer',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @param  Builder<Booking>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    /** @param  Builder<Booking>  $query */
    public function scopeOverlapping(Builder $query, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $query->where('starts_at', '<', $end)->where('ends_at', '>', $start);
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    /** Label status untuk antarmuka. */
    public function statusLabel(): string
    {
        if ($this->status === self::STATUS_DISETUJUI && $this->ends_at->isPast()) {
            return 'Selesai';
        }

        return $this->status === self::STATUS_DIAJUKAN ? 'Menunggu persetujuan' : $this->status;
    }
}
