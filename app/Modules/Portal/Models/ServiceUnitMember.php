<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceUnitMember extends Model
{
    protected $table = 'portal.service_unit_members';

    protected $fillable = ['service_unit_id', 'user_id', 'is_coordinator'];

    protected function casts(): array
    {
        return ['is_coordinator' => 'boolean'];
    }

    /** @return BelongsTo<ServiceUnit, $this> */
    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(ServiceUnit::class, 'service_unit_id');
    }
}
