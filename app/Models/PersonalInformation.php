<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalInformation extends Model
{
    protected $table = 'personal_informations';

    protected $fillable = [
        'resume_id',
        'first_name',
        'last_name',
        'professional_title',
        'email',
        'phone',
        'address',
        'city',
        'country',
        'linkedin',
        'website',
        'summary',
        'photo',
    ];

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }
}