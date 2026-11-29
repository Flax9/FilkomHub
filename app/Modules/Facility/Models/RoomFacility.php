<?php

namespace App\Modules\Facility\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $room_id
 * @property string $name
 */
class RoomFacility extends Model
{
    public $timestamps = false;

    protected $table = 'facility.room_facilities';

    protected $fillable = ['room_id', 'name'];
}
