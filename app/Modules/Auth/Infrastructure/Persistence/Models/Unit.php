<?php

namespace App\Modules\Auth\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

/** auth.units: unit kerja (LAY-01..07 dan unit pengelola fasilitas). */
class Unit extends Model
{
    protected $connection = 'auth';

    protected $table = 'units';

    protected $fillable = ['kode', 'nama', 'jenis'];

    public $timestamps = false;
}
