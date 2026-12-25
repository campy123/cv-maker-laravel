<?php

namespace App\Models;

use App\Models\Language;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Resume extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'language',
        'template',
        'status',
    ];

    /**
     * User propriétaire du CV.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Informations personnelles du CV.
     */
    public function personalInformation(): HasOne
    {
        return $this->hasOne(PersonalInformation::class);
    }
    public function experiences(): HasMany
    {
        return $this->hasMany(Experience::class)
            ->orderBy('sort_order');
    }
    public function educations(): HasMany
    {
        return $this->hasMany(Education::class)
            ->orderBy('sort_order');
    }
    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class)
            ->orderBy('sort_order');
    }
    public function languages(): HasMany
    {
        return $this->hasMany(Language::class)
            ->orderBy('sort_order');
    }
    public function customSections(): HasMany
    {
        return $this->hasMany(CustomSection::class)
            ->orderBy('sort_order');
    }

       /**
     * Payments associated with this resume.
     */
    public function payments()
    {
        return $this->hasMany(\App\Models\Payment::class);
    }

    /**
     * Immutable snapshots created for PDF download purchases.
     */
    public function versions(): HasMany
    {
        return $this->hasMany(ResumeVersion::class)
            ->orderBy('version_number');
    }
}
