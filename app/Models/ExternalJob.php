<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/**
 * Offre publiée sur un site tiers (Remotive, Jooble…), conservée le temps de
 * l'afficher aux candidats. La candidature se fait sur le site d'origine.
 */
class ExternalJob extends Model
{
    use Prunable;

    protected $fillable = [
        'source', 'external_id', 'title', 'company', 'location', 'remote',
        'contract_type', 'salary', 'excerpt', 'url', 'skill_keys',
        'published_at', 'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'remote' => 'boolean',
            'skill_keys' => 'array',
            'published_at' => 'datetime',
            'fetched_at' => 'datetime',
        ];
    }

    public function prunable(): Builder
    {
        return static::where('fetched_at', '<', now()->subDays(config('external_jobs.retention_days', 30)));
    }

    public function sourceLabel(): string
    {
        return __('external_jobs.sources.'.$this->source);
    }
}
