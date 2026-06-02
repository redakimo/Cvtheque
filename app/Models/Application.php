<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Application extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUSES = [
        'received' => 'Reçue',
        'pre_selected' => 'Présélectionnée',
        'interview_scheduled' => 'Entretien planifié',
        'evaluated' => 'Évaluation',
        'retained' => 'Retenue',
        'rejected' => 'Refusée',
        'withdrawn' => 'Retirée',
    ];

    protected $fillable = [
        'candidate_id', 'job_offer_id', 'cv_id', 'cover_letter',
        'status', 'matching_score', 'matching_details',
        'rejection_reason', 'viewed_at', 'status_changed_at',
    ];

    protected function casts(): array
    {
        return [
            'matching_score' => 'integer',
            'matching_details' => 'array',
            'viewed_at' => 'datetime',
            'status_changed_at' => 'datetime',
        ];
    }

    // ─── Relations ───────────────────────────────────────────────────────────
    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function jobOffer(): BelongsTo
    {
        return $this->belongsTo(JobOffer::class);
    }

    public function cv(): BelongsTo
    {
        return $this->belongsTo(Cv::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ApplicationNote::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class);
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class);
    }

    // ─── Méthodes utilitaires ─────────────────────────────────────────────────
    public function updateStatus(string $status, ?string $comment = null, ?int $userId = null): void
    {
        $old = $this->status;
        $this->update([
            'status' => $status,
            'status_changed_at' => now(),
        ]);

        $this->statusHistory()->create([
            'user_id' => $userId,
            'from_status' => $old,
            'to_status' => $status,
            'comment' => $comment,
        ]);
    }
}
