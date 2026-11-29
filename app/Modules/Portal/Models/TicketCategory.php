<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketCategory extends Model
{
    protected $table = 'portal.ticket_categories';

    protected $fillable = [
        'slug',
        'name',
        'group_name',
        'redirect_url',
        'redirect_label',
        'route_by_prodi',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'route_by_prodi' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return HasMany<RoutingRule, $this> */
    public function routingRules(): HasMany
    {
        return $this->hasMany(RoutingRule::class, 'category_id');
    }
}
