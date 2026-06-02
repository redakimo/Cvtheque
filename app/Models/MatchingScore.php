<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchingScore extends Model
{
    protected $fillable = [
        'candidate_id', 'job_offer_id', 'total_score',
        'skills_score', 'experience_score', 'location_score',
        'availability_score', 'salary_score', 'details', 'computed_at',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'computed_at' => 'datetime',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function jobOffer(): BelongsTo
    {
        return $this->belongsTo(JobOffer::class);
    }
}
