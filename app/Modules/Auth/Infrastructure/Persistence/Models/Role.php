<?php

namespace App\Modules\Auth\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

/** auth.roles */
class Role extends Model
{
    protected $connection = 'auth';

    protected $table = 'roles';

    protected $fillable = ['kode', 'nama'];

    public $timestamps = false;
}
