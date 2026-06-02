<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Experience extends Model
{
    protected $fillable = [
        'candidate_id', 'company_name', 'position', 'description',
        'location', 'start_date', 'end_date', 'current',
        'employment_type', 'achievements',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'current' => 'boolean',
            'achievements' => 'array',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function getDurationMonthsAttribute(): int
    {
        $end = $this->current ? now() : $this->end_date;
        return (int) $this->start_date->diffInMonths($end);
    }
}
