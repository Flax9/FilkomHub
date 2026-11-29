<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $table = 'portal.notifications';

    protected $fillable = ['user_id', 'source_module', 'level', 'title', 'message', 'url', 'idempotency_key', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }
}
