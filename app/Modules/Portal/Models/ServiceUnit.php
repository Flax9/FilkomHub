<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceUnit extends Model
{
    protected $table = 'portal.service_units';

    protected $fillable = [
        'code',
        'name',
        'department_prodi',
        'description',
        'operational_hours',
        'location',
        'contact_info',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<ServiceUnitMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(ServiceUnitMember::class, 'service_unit_id');
    }

    /** @return HasMany<RoutingRule, $this> */
    public function routingRules(): HasMany
    {
        return $this->hasMany(RoutingRule::class, 'service_unit_id');
    }

    /** @return HasMany<Faq, $this> */
    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class, 'service_unit_id');
    }
}
