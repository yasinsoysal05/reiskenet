<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CategoryVersion extends Model
{
    protected $fillable = [
        'category_id',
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

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function compareWith(CategoryVersion $otherVersion): array
    {
        $differences = [];

        if ($this->blocks !== $otherVersion->blocks) {
            $differences['blocks'] = [
                'current' => $this->blocks,
                'other' => $otherVersion->blocks
            ];
        }

        if ($this->content !== $otherVersion->content) {
            $differences['content'] = [
                'current' => $this->content,
                'other' => $otherVersion->content
            ];
        }

        if ($this->meta_data !== $otherVersion->meta_data) {
            $differences['meta_data'] = [
                'current' => $this->meta_data,
                'other' => $otherVersion->meta_data
            ];
        }

        return $differences;
    }
}
