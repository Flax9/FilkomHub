<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Faq extends Model
{
    protected $table = 'portal.faqs';

    protected $fillable = [
        'category_id',
        'service_unit_id',
        'slug',
        'question',
        'answer',
        'keywords',
        'is_active',
        'is_featured',
        'sort_order',
        'reference_links',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'attachment_size',
        'view_count',
        'helpful_count',
        'not_helpful_count',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'reference_links' => 'array',
            'attachment_size' => 'integer',
            'view_count' => 'integer',
            'helpful_count' => 'integer',
            'not_helpful_count' => 'integer',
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

    public function hasAttachment(): bool
    {
        return is_string($this->attachment_path) && trim($this->attachment_path) !== '';
    }

    /**
     * Mengembalikan daftar tautan referensi yang hanya menggunakan skema http atau https yang aman.
     *
     * @return list<array{label: string, url: string}>
     */
    public function safeReferenceLinks(): array
    {
        $links = $this->reference_links;
        if (! is_array($links)) {
            return [];
        }

        $safe = [];
        foreach ($links as $item) {
            if (! is_array($item)) {
                continue;
            }

            $url = trim((string) ($item['url'] ?? ''));
            if ($url === '' || preg_match('/^https?:\/\//i', $url) !== 1) {
                continue;
            }

            $label = trim((string) ($item['label'] ?? ''));
            $safe[] = [
                'label' => $label !== '' ? $label : $url,
                'url' => $url,
            ];
        }

        return $safe;
    }
}
