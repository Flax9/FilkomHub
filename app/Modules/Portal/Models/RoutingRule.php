<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoutingRule extends Model
{
    protected $table = 'portal.routing_rules';

    protected $fillable = [
        'category_id',
        'service_unit_id',
        'prodi',
        'sla_business_days',
        'sla_hours',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sla_business_days' => 'integer',
            'sla_hours' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<TicketCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'category_id');
    }

    /** @return BelongsTo<ServiceUnit, $this> */
    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(ServiceUnit::class, 'service_unit_id');
    }
}
