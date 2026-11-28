<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'portal.audit_logs';

    public $timestamps = false;

    protected $fillable = [
        'actor_id',
        'action',
        'object_type',
        'object_id',
        'old_values',
        'new_values',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
