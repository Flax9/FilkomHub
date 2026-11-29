<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceUnit extends Model
{
    protected $table = 'portal.service_units';

    protected $fillable = ['code', 'name', 'department_prodi', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<ServiceUnitMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(ServiceUnitMember::class, 'service_unit_id');
    }
}
