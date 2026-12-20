<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certification extends Model
{
    /** formation (cours, formation continue) ou certification (examen, accréditation) */
    public const KINDS = ['training', 'certification'];

    protected $fillable = [
        'candidate_id', 'kind', 'name', 'issuer', 'issued_at',
        'expires_at', 'duration_hours', 'credential_id', 'credential_url', 'description',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }
}
