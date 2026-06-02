<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class JobOffer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'recruiter_id', 'company_id', 'job_category_id', 'title', 'slug',
        'description', 'requirements', 'benefits',
        'location', 'city', 'country', 'latitude', 'longitude',
        'remote', 'remote_type', 'contract_type', 'experience_level',
        'experience_years_min', 'experience_years_max', 'education_level',
        'salary_min', 'salary_max', 'salary_currency', 'salary_period', 'salary_visible',
        'status', 'published_at', 'expires_at', 'positions',
        'views', 'applications_count', 'is_urgent', 'is_featured',
        'languages_required', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'remote' => 'boolean',
            'salary_visible' => 'boolean',
            'is_urgent' => 'boolean',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'salary_min' => 'decimal:2',
            'salary_max' => 'decimal:2',
            'languages_required' => 'array',
            'meta' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (JobOffer $offer) {
            if (empty($offer->slug)) {
                $offer->slug = Str::slug($offer->title) . '-' . Str::random(6);
            }
        });
    }

    // ─── Relations ───────────────────────────────────────────────────────────
    public function recruiter(): BelongsTo
    {
        return $this->belongsTo(Recruiter::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'job_category_id');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'job_offer_skills')
            ->withPivot('required')
            ->withTimestamps();
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function matchingScores(): HasMany
    {
        return $this->hasMany(MatchingScore::class);
    }

    // ─── Scopes ──────────────────────────────────────────────────────────────
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function scopeActive($query)
    {
        return $query->published();
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
