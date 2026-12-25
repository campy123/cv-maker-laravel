<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class ResumeVersion extends Model
{
    protected $fillable = [
        'resume_id',
        'version_number',
        'snapshot',
        'content_hash',
        'source',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'version_number' => 'integer',
    ];

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Resume versions are immutable.');
        });

        static::deleting(function (): never {
            throw new LogicException('Resume versions cannot be deleted directly.');
        });
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isPaid(): bool
    {
        return app(\App\Services\EligiblePayment::class)->existsForVersion($this);
    }
}
