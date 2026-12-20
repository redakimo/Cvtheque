<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Education extends Model
{
    // « education » est indénombrable pour l'inflecteur Laravel : la table est « educations »
    protected $table = 'educations';

    protected $fillable = [
        'candidate_id', 'school', 'degree', 'field_of_study',
        'description', 'start_year', 'end_year', 'current', 'grade', 'location',
    ];

    protected function casts(): array
    {
        return ['current' => 'boolean'];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }
}
