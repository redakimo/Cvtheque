<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Education extends Model
{
    /** Niveaux de diplôme (libellés : lang/fr/profile.php) */
    public const LEVELS = ['bac', 'bac+2', 'bac+3', 'bac+4', 'bac+5', 'doctorat', 'autre'];

    // « education » est indénombrable pour l'inflecteur Laravel : la table est « educations »
    protected $table = 'educations';

    protected $fillable = [
        'candidate_id', 'school', 'degree', 'field_of_study',
        'description', 'start_year', 'end_year', 'current', 'grade', 'location', 'level',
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
