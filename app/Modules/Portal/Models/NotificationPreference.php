<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationPreference extends Model
{
    protected $table = 'portal.notification_preferences';

    protected $fillable = ['user_id', 'category', 'in_app', 'email'];

    protected function casts(): array
    {
        return [
            'in_app' => 'boolean',
            'email' => 'boolean',
        ];
    }
}
