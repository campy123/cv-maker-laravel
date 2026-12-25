<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomSection extends Model
{
    protected $fillable = [
        'resume_id',
        'title',
        'sort_order',
    ];

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CustomSectionItem::class)
            ->orderBy('sort_order');
    }
}