<?php

namespace App\Modules\Facility\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Ruang FILKOM. Kode ruang (F2.3) adalah identitas utama yang ditampilkan.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $type
 * @property string $building
 * @property int $floor
 * @property int $capacity
 * @property string $unit
 * @property bool $requires_approval
 * @property bool $is_active
 * @property string|null $inactive_reason
 * @property-read RoomRule|null $rule
 */
class Room extends Model
{
    protected $table = 'facility.rooms';

    protected $fillable = [
        'code', 'name', 'type', 'building', 'floor', 'capacity', 'unit',
        'requires_approval', 'is_active', 'inactive_reason',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'requires_approval' => 'boolean',
            'floor' => 'integer',
            'capacity' => 'integer',
        ];
    }

    /** Route model binding memakai kode ruang: /facility/ruang/F2.3 */
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function rule(): HasOne
    {
        return $this->hasOne(RoomRule::class);
    }

    public function facilities(): HasMany
    {
        return $this->hasMany(RoomFacility::class)->orderBy('name');
    }

    public function classSchedules(): HasMany
    {
        return $this->hasMany(ClassSchedule::class);
    }

    public function maintenanceSchedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** Nama unit pengelola yang mudah dibaca. */
    public function unitLabel(): string
    {
        return config("filkomhub.units.{$this->unit}", $this->unit);
    }

    /** @return list<string> */
    public function facilityNames(): array
    {
        return $this->facilities->pluck('name')->all();
    }
}
