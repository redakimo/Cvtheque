<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Skill extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'normalized_key', 'category'];

    protected static function booted(): void
    {
        // La clé normalisée suit toujours le nom (voir App\Support\SkillCatalog)
        static::saving(function (Skill $skill) {
            $skill->name = \App\Support\SkillCatalog::canonicalName($skill->name);
            $skill->normalized_key = \App\Support\SkillCatalog::key($skill->name);
        });
    }

    public function candidates(): BelongsToMany
    {
        return $this->belongsToMany(Candidate::class, 'candidate_skills')
            ->withPivot(['level', 'years'])
            ->withTimestamps();
    }

    public function jobOffers(): BelongsToMany
    {
        return $this->belongsToMany(JobOffer::class, 'job_offer_skills')
            ->withPivot('required')
            ->withTimestamps();
    }
}
