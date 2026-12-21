<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageVersion extends Model
{
    protected $fillable = [
        'page_id',
        'version_number',
        'description',
        'blocks',
        'content',
        'meta_data',
        'is_active',
        'created_by'
    ];

    protected $casts = [
        'blocks' => 'array',
        'meta_data' => 'array',
        'is_active' => 'boolean',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function compareWith(PageVersion $otherVersion): array
    {
        $differences = [];

        // Blocks karşılaştırması
        if ($this->blocks !== $otherVersion->blocks) {
            $differences['blocks'] = [
                'current' => $this->blocks,
                'other' => $otherVersion->blocks
            ];
        }

        // Content karşılaştırması
        if ($this->content !== $otherVersion->content) {
            $differences['content'] = [
                'current' => $this->content,
                'other' => $otherVersion->content
            ];
        }

        // Meta data karşılaştırması
        if ($this->meta_data !== $otherVersion->meta_data) {
            $differences['meta_data'] = [
                'current' => $this->meta_data,
                'other' => $otherVersion->meta_data
            ];
        }

        return $differences;
    }
}
