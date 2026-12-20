<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Candidate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'headline', 'summary', 'photo',
        'birth_date', 'nationality', 'address', 'city', 'country',
        'postal_code', 'latitude', 'longitude', 'phone',
        'linkedin_url', 'github_url', 'portfolio_url',
        'availability', 'available_from', 'contract_type',
        'salary_min', 'salary_max', 'salary_currency', 'salary_period', 'salary_negotiable',
        'open_to_relocation', 'remote_work', 'privacy_level',
        'ai_assistant_consent', 'ai_assistant_consent_at',
        'profile_completed', 'profile_completion', 'cv_views', 'profile_views',
        'last_active_at', 'desired_locations', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'available_from' => 'date',
            'salary_min' => 'decimal:2',
            'salary_max' => 'decimal:2',
            'salary_negotiable' => 'boolean',
            'open_to_relocation' => 'boolean',
            'remote_work' => 'boolean',
            'ai_assistant_consent' => 'boolean',
            'ai_assistant_consent_at' => 'datetime',
            'profile_completed' => 'boolean',
            'last_active_at' => 'datetime',
            'desired_locations' => 'array',
            'meta' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Date de l'accord (ou du retrait) pour l'assistant IA des recruteurs
        static::saving(function (self $candidate) {
            if ($candidate->isDirty('ai_assistant_consent')) {
                $candidate->ai_assistant_consent_at = $candidate->ai_assistant_consent ? now() : null;
            }
        });
    }

    // ─── Relations ───────────────────────────────────────────────────────────
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cvs(): HasMany
    {
        return $this->hasMany(Cv::class);
    }

    public function cvImports(): HasMany
    {
        return $this->hasMany(CvImport::class);
    }

    public function primaryCv()
    {
        return $this->hasOne(Cv::class)->where('is_primary', true);
    }

    public function educations(): HasMany
    {
        return $this->hasMany(Education::class)->orderByDesc('start_year');
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(Experience::class)->orderByDesc('start_date');
    }

    public function skills(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'candidate_skills')
            ->withPivot(['level', 'years'])
            ->withTimestamps();
    }

    public function languages(): HasMany
    {
        return $this->hasMany(Language::class);
    }

    public function certifications(): HasMany
    {
        return $this->hasMany(Certification::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function savedJobs(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(JobOffer::class, 'saved_jobs')->withTimestamps();
    }

    public function matchingScores(): HasMany
    {
        return $this->hasMany(MatchingScore::class);
    }

    // ─── Accessors ───────────────────────────────────────────────────────────
    public function getPhotoUrlAttribute(): string
    {
        if ($this->photo) {
            return \App\Support\PrivateFile::url($this->photo);
        }
        return $this->user->avatar_url;
    }

    public function getFullNameAttribute(): string
    {
        return $this->user->full_name;
    }

    // ─── Méthodes utilitaires ─────────────────────────────────────────────────
    public function calculateCompletionPercentage(): int
    {
        $fields = [
            'headline' => 10,
            'summary' => 10,
            'photo' => 5,
            'city' => 5,
            'phone' => 5,
        ];

        $score = 0;
        foreach ($fields as $field => $weight) {
            if (!empty($this->$field)) {
                $score += $weight;
            }
        }

        if ($this->educations()->count() > 0) $score += 15;
        if ($this->experiences()->count() > 0) $score += 20;
        if ($this->skills()->count() >= 3) $score += 15;
        if ($this->languages()->count() > 0) $score += 10;
        if ($this->cvs()->count() > 0) $score += 5;

        return min(100, $score);
    }

    public function isPubliclyVisible(): bool
    {
        return in_array($this->privacy_level, ['public', 'restricted']);
    }
}
