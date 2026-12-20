<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Conversation avec l'assistant IA.
 *
 * api_messages garde l'historique exact envoyé à l'API, réflexions et appels
 * d'outils compris : il n'est jamais réécrit, seulement prolongé. transcript
 * ne contient que ce que voit l'utilisateur.
 */
class AssistantConversation extends Model
{
    use Prunable;

    public const AUDIENCES = ['candidate', 'recruiter'];

    protected $fillable = [
        'user_id', 'audience', 'title', 'api_messages', 'transcript',
        'status', 'error', 'consent_at', 'last_message_at',
    ];

    protected $attributes = [
        'api_messages' => '[]',
        'transcript' => '[]',
        'status' => 'idle',
    ];

    protected function casts(): array
    {
        return [
            'api_messages' => 'array',
            'transcript' => 'array',
            'consent_at' => 'datetime',
            'last_message_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $conversation) {
            $conversation->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    /** Nombre de questions posées par l'utilisateur. */
    public function questionCount(): int
    {
        return collect($this->transcript)->where('role', 'user')->count();
    }

    /** Conservation limitée (loi 09-08) : supprimée après N jours sans message. */
    public function prunable(): Builder
    {
        $days = (int) config('services.anthropic.assistant.retention_days', 30);

        return static::where(fn (Builder $q) => $q
            ->where('last_message_at', '<', now()->subDays($days))
            ->orWhere(fn (Builder $q) => $q->whereNull('last_message_at')->where('created_at', '<', now()->subDays($days))));
    }
}
