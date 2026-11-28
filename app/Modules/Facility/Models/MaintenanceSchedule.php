<?php

namespace App\Modules\Facility\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Jadwal perawatan ruang (FAC-F-14). Selama perawatan ruang tidak tersedia.
 *
 * @property int $room_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property string|null $recurrence
 * @property string $note
 */
class MaintenanceSchedule extends Model
{
    protected $table = 'facility.maintenance_schedules';

    protected $fillable = ['room_id', 'starts_at', 'ends_at', 'recurrence', 'recurrence_until', 'note', 'created_by'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'recurrence_until' => 'immutable_date',
        ];
    }
}
