<?php

namespace App\Modules\Facility\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $table = 'facility.rooms';

    protected $fillable = ['code', 'name', 'building', 'floor', 'capacity', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
