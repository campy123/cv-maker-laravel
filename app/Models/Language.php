<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Language;
use App\Models\Resume;
use App\Models\Skill;
use Illuminate\Http\Request;

class Language extends Model
{
    protected $table = 'languages';

    protected $fillable = [
        'resume_id',
        'name',
        'level',
        'sort_order',
    ];

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }
}