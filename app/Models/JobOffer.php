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

    /**
     * Données structurées schema.org/JobPosting, lues par Google pour afficher
     * l'offre dans ses résultats d'emploi. Réservées aux offres publiées sur
     * CVthèque : les offres externes n'en ont jamais (conditions des sources).
     */
    public function structuredData(): array
    {
        $types = ['cdi' => 'FULL_TIME', 'cdd' => 'TEMPORARY', 'freelance' => 'CONTRACTOR', 'stage' => 'INTERN', 'alternance' => 'OTHER'];
        $country = Str::lower(Str::ascii((string) $this->country)) === 'maroc' ? 'MA' : $this->country;

        $data = [
            '@context' => 'https://schema.org/',
            '@type' => 'JobPosting',
            'title' => $this->title,
            'description' => nl2br(e($this->description)),
            'datePosted' => ($this->published_at ?? $this->created_at)?->toDateString(),
            'employmentType' => $types[$this->contract_type] ?? 'OTHER',
            'hiringOrganization' => array_filter([
                '@type' => 'Organization',
                'name' => $this->company?->name,
                'sameAs' => $this->company?->website,
            ]),
            'jobLocation' => [
                '@type' => 'Place',
                'address' => array_filter([
                    '@type' => 'PostalAddress',
                    'addressLocality' => $this->city,
                    'addressCountry' => $country,
                ]),
            ],
            'directApply' => true,
        ];

        if ($this->expires_at) {
            $data['validThrough'] = $this->expires_at->toIso8601String();
        }

        if ($this->remote_type === 'full_remote') {
            $data['jobLocationType'] = 'TELECOMMUTE';
            $data['applicantLocationRequirements'] = ['@type' => 'Country', 'name' => $country];
        }

        // Rémunération : seulement si le recruteur a choisi de l'afficher
        if ($this->salary_visible && ($this->salary_min || $this->salary_max)) {
            $data['baseSalary'] = [
                '@type' => 'MonetaryAmount',
                'currency' => $this->salary_currency ?? 'MAD',
                'value' => array_filter([
                    '@type' => 'QuantitativeValue',
                    'minValue' => $this->salary_min ? (float) $this->salary_min : null,
                    'maxValue' => $this->salary_max ? (float) $this->salary_max : null,
                    'unitText' => $this->salary_period === 'yearly' ? 'YEAR' : 'MONTH',
                ]),
            ];
        }

        return $data;
    }
}
