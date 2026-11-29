<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ticket extends Model
{
    public const STATUS_DIAJUKAN = 'Diajukan';

    public const STATUS_DIPROSES = 'Diproses';

    public const STATUS_SELESAI = 'Selesai';

    public const SERVICE_TYPE_PERTANYAAN = 'Ajukan Pertanyaan';

    public const SERVICE_TYPE_BANTUAN = 'Bantuan Penanganan / Layanan';

    public const SERVICE_TYPE_KELUHAN = 'Sampaikan Keluhan';

    /** @var list<string> */
    public const SERVICE_TYPES = [
        self::SERVICE_TYPE_PERTANYAAN,
        self::SERVICE_TYPE_BANTUAN,
        self::SERVICE_TYPE_KELUHAN,
    ];

    protected $table = 'portal.tickets';

    protected $fillable = [
        'ticket_number',
        'student_id',
        'source_module',
        'category_id',
        'service_unit_id',
        'service_type',
        'requester_prodi',
        'topic',
        'description',
        'status',
        'sla_due_at',
        'sla_breached_at',
        'first_responded_at',
        'resolved_at',
        'reopened_until',
        'advisor_case_ref',
    ];

    protected function casts(): array
    {
        return [
            'sla_due_at' => 'datetime',
            'sla_breached_at' => 'datetime',
            'first_responded_at' => 'datetime',
            'resolved_at' => 'datetime',
            'reopened_until' => 'datetime',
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

    /** @return HasMany<TicketComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class, 'ticket_id')->orderBy('created_at');
    }

    /** @return HasMany<TicketHistory, $this> */
    public function histories(): HasMany
    {
        return $this->hasMany(TicketHistory::class, 'ticket_id')->orderByDesc('occurred_at');
    }

    /** @return HasMany<TicketAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class, 'ticket_id');
    }

    /** @return HasMany<TicketAttachment, $this> */
    public function initialAttachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class, 'ticket_id')->whereNull('comment_id');
    }

    /** @return HasOne<Rating, $this> */
    public function rating(): HasOne
    {
        return $this->hasOne(Rating::class, 'ticket_id');
    }
}
