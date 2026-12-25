<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomSectionItem extends Model
{
    // Fields that can be safely assigned when creating an item.
    protected $fillable = [
        'custom_section_id',
        'title',
        'content',
        'sort_order',
    ];

    // Each item belongs to one custom section.
    public function customSection(): BelongsTo
    {
        return $this->belongsTo(CustomSection::class);
    }
}