<?php

namespace App\Modules\Facility\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jadwal perawatan ruang (FAC-F-14). Selama perawatan ruang tidak tersedia.
 * Perawatan berulang disimpan per kejadian dengan series_id yang sama.
 *
 * @property int $id
 * @property int $room_id
 * @property string|null $series_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property string|null $recurrence
 * @property CarbonImmutable|null $recurrence_until
 * @property string $note
 * @property int $created_by
 * @property-read Room $room
 */
class MaintenanceSchedule extends Model
{
    public const RECURRENCE_WEEKLY = 'weekly';

    protected $table = 'facility.maintenance_schedules';

    protected $fillable = ['room_id', 'series_id', 'starts_at', 'ends_at', 'recurrence', 'recurrence_until', 'note', 'created_by'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'recurrence_until' => 'immutable_date',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function isOngoing(?CarbonImmutable $now = null): bool
    {
        $now ??= CarbonImmutable::now();

        return $this->starts_at <= $now && $this->ends_at > $now;
    }

    /** "Sen, 30 Nov 2026, 13.00–16.00" atau rentang lintas hari "Sen, 30 Nov 2026 13.00 s.d. Rab, 2 Des 2026 17.00" */
    public function scheduleLabel(): string
    {
        $start = $this->starts_at->locale('id');
        $end = $this->ends_at->locale('id');

        return $start->isSameDay($end)
            ? $start->translatedFormat('D, j M Y').', '.$start->format('H.i').'–'.$end->format('H.i')
            : $start->translatedFormat('D, j M Y H.i').' s.d. '.$end->translatedFormat('D, j M Y H.i');
    }
}
