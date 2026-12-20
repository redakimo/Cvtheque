<?php

namespace App\Jobs;

use App\Models\AssistantConversation;
use App\Services\Assistant\AssistantService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/** Traite la dernière question d'une conversation avec l'assistant IA. */
class ProcessAssistantTurn implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** Le client gère ses propres reprises ; l'utilisateur peut relancer. */
    public int $tries = 1;

    /** Plusieurs appels au modèle et aux outils (cf. queue.redis.retry_after). */
    public int $timeout = 900;

    public function __construct(public int $conversationId)
    {
    }

    public function handle(AssistantService $assistant): void
    {
        $conversation = AssistantConversation::find($this->conversationId);
        if ($conversation) {
            $assistant->runTurn($conversation);
        }
    }

    public function failed(?Throwable $e): void
    {
        AssistantConversation::whereKey($this->conversationId)
            ->where('status', 'processing')
            ->update(['status' => 'failed', 'error' => __('assistant.errors.generic')]);
    }
}
