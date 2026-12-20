<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'logo', 'cover_image', 'description',
        'website', 'email', 'phone', 'address', 'city', 'country', 'postal_code',
        'latitude', 'longitude', 'industry', 'size', 'founded_year',
        'registration_number', 'tax_id', 'status', 'is_verified',
        'verified_at', 'verified_by', 'social_links', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
            'social_links' => 'array',
            'meta' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Company $company) {
            if (empty($company->slug)) {
                $company->slug = Str::slug($company->name);
            }
        });
    }

    // ─── Relations ───────────────────────────────────────────────────────────
    public function recruiters(): HasMany
    {
        return $this->hasMany(Recruiter::class);
    }

    public function jobOffers(): HasMany
    {
        return $this->hasMany(JobOffer::class);
    }

    public function activeJobs(): HasMany
    {
        return $this->hasMany(JobOffer::class)->where('status', 'published');
    }

    // ─── Accessors ───────────────────────────────────────────────────────────
    public function getLogoUrlAttribute(): ?string
    {
        if ($this->logo) {
            return \App\Support\PrivateFile::url($this->logo);
        }
        return null;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
