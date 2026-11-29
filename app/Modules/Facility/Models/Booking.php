<?php

namespace App\Modules\Facility\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
 * @property list<string>|null $needs
 * @property string|null $note
 * @property-read Room $room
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
        'decided_by', 'decided_at', 'rejection_reason', 'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'decided_at' => 'immutable_datetime',
            'reminder_sent_at' => 'immutable_datetime',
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

    public function histories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('id');
    }

    /** Booking aktif yang belum dimulai boleh diubah atau dibatalkan pemiliknya (FAC-F-03). */
    public function isChangeable(): bool
    {
        return $this->isActive() && $this->starts_at->isFuture();
    }

    public function isFinished(): bool
    {
        return $this->status === self::STATUS_DISETUJUI && $this->ends_at->isPast();
    }

    /** Label status untuk antarmuka. */
    public function statusLabel(): string
    {
        if ($this->isFinished()) {
            return 'Selesai';
        }

        return $this->status === self::STATUS_DIAJUKAN ? 'Menunggu persetujuan' : $this->status;
    }

    /** Nada badge sesuai prototipe (STATUS_TONE.booking). */
    public function statusTone(): string
    {
        if ($this->isFinished()) {
            return 'info';
        }

        return match ($this->status) {
            self::STATUS_DIAJUKAN => 'warn',
            self::STATUS_DISETUJUI => 'ok',
            self::STATUS_DITOLAK => 'bad',
            default => 'idle',
        };
    }

    public function activityLabel(): string
    {
        return $this->activity_type === self::ACTIVITY_AKADEMIK ? 'Akademik' : 'Non-akademik';
    }

    /** "Sen, 30 Nov 2026, 13.00–15.00" */
    public function scheduleLabel(): string
    {
        return $this->starts_at->locale('id')->translatedFormat('D, j M Y')
            .', '.$this->starts_at->format('H.i').'–'.$this->ends_at->format('H.i');
    }
}
