<?php

namespace App\Modules\Facility\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Salinan baca-saja jadwal kuliah dari Sistem Akademik (FAC-F-05). Diisi ClassScheduleSync.
 *
 * @property int $room_id
 * @property int $weekday ISO, 1 = Senin
 * @property string $starts_at
 * @property string $ends_at
 * @property string $course_code
 * @property string $course_name
 * @property string $class_name
 */
class ClassSchedule extends Model
{
    public $timestamps = false;

    protected $table = 'facility.class_schedules';

    protected $fillable = [
        'room_id', 'weekday', 'starts_at', 'ends_at', 'course_code', 'course_name',
        'class_name', 'semester', 'synced_at',
    ];

    protected function casts(): array
    {
        return ['weekday' => 'integer', 'synced_at' => 'datetime'];
    }

    public function label(): string
    {
        return "{$this->course_name} ({$this->class_name})";
    }
}
