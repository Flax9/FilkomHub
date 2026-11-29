<?php

namespace App\Modules\Facility\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aturan penggunaan ruang (FAC-F-08): jam operasional, durasi maksimum, batas pengajuan.
 *
 * @property int $room_id
 * @property string $opens_at "07:00:00"
 * @property string $closes_at "21:00:00"
 * @property int $max_duration_minutes
 * @property int $lead_days
 */
class RoomRule extends Model
{
    protected $table = 'facility.room_rules';

    protected $fillable = ['room_id', 'opens_at', 'closes_at', 'max_duration_minutes', 'lead_days'];

    protected function casts(): array
    {
        return ['max_duration_minutes' => 'integer', 'lead_days' => 'integer'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function opensAtMinutes(): int
    {
        return self::toMinutes($this->opens_at);
    }

    public function closesAtMinutes(): int
    {
        return self::toMinutes($this->closes_at);
    }

    /** "07:30" atau "07:30:00" -> 450 */
    public static function toMinutes(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return $hour * 60 + $minute;
    }
}
