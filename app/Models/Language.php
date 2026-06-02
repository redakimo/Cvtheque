<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Language extends Model
{
    protected $fillable = ['candidate_id', 'name', 'level'];

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function getLevelLabelAttribute(): string
    {
        return match($this->level) {
            'a1' => 'Débutant (A1)', 'a2' => 'Élémentaire (A2)',
            'b1' => 'Intermédiaire (B1)', 'b2' => 'Intermédiaire avancé (B2)',
            'c1' => 'Avancé (C1)', 'c2' => 'Maîtrise (C2)',
            'native' => 'Langue maternelle',
            default => $this->level,
        };
    }
}
