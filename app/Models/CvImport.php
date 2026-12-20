<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CvImport extends Model
{
    use HasUuids, Prunable;

    /** Durée de conservation d'un import non confirmé */
    public const RETENTION_HOURS = 24;

    protected $fillable = [
        'candidate_id', 'status', 'parser', 'ai_consent',
        'original_filename', 'mime_type', 'file_path', 'result', 'notice',
    ];

    protected function casts(): array
    {
        return [
            'ai_consent' => 'boolean',
            'result' => 'array',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function isFinished(): bool
    {
        return in_array($this->status, ['done', 'failed'], true);
    }

    /** Supprime le fichier source du stockage, s'il existe encore. */
    public function deleteSourceFile(): void
    {
        if ($this->file_path) {
            Storage::disk('minio')->delete($this->file_path);
            $this->forceFill(['file_path' => null])->save();
        }
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subHours(self::RETENTION_HOURS));
    }

    protected function pruning(): void
    {
        if ($this->file_path) {
            Storage::disk('minio')->delete($this->file_path);
        }
    }
}
