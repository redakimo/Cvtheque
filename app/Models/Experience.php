<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Experience extends Model
{
    /** Types de contrat d'une expérience (libellés : lang/fr/profile.php) */
    public const EMPLOYMENT_TYPES = ['cdi', 'cdd', 'freelance', 'interim', 'alternance', 'benevolat'];

    /** Types de stage : un stage est une expérience de l'un de ces types */
    public const INTERNSHIP_TYPES = ['stage_pfe', 'stage', 'stage_observation'];

    public function isInternship(): bool
    {
        return in_array($this->employment_type, self::INTERNSHIP_TYPES, true);
    }

    protected $fillable = [
        'candidate_id', 'company_name', 'sector', 'position', 'description',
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
