<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatbotLog extends Model
{
    protected $table = 'portal.chatbot_logs';

    protected $fillable = [
        'user_id',
        'question',
        'matched_faq_id',
        'helpful',
        'converted_to_ticket_id',
        'is_resolved_as_faq',
    ];

    protected function casts(): array
    {
        return [
            'helpful' => 'boolean',
            'is_resolved_as_faq' => 'boolean',
        ];
    }

    /** @return BelongsTo<Faq, $this> */
    public function matchedFaq(): BelongsTo
    {
        return $this->belongsTo(Faq::class, 'matched_faq_id');
    }
}
