<?php

namespace App\Services\Assistant;

use App\Jobs\ProcessAssistantTurn;
use App\Models\AssistantConversation;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Conseiller carrière (candidats) et assistant recrutement (recruteurs).
 *
 * Chaque question est traitée en file d'attente (ProcessAssistantTurn) : appel
 * au modèle, exécution des outils demandés, nouvel appel, jusqu'à la réponse.
 * L'historique envoyé à l'API n'est complété qu'une fois le tour réussi, et
 * jamais réécrit : un tour en échec est abandonné et peut être relancé.
 */
class AssistantService
{
    public function __construct(
        private readonly AssistantClient $client,
        private readonly array $config = [],
    ) {
    }

    public function isAvailable(): bool
    {
        return (bool) ($this->config['enabled'] ?? false) && filled($this->config['api_key'] ?? null);
    }

    public function maxQuestions(): int
    {
        return (int) ($this->config['max_questions'] ?? 30);
    }

    public function start(User $user, string $audience, string $question): AssistantConversation
    {
        $conversation = AssistantConversation::create([
            'user_id' => $user->id,
            'audience' => $audience,
            'title' => Str::limit(trim(preg_replace('/\s+/u', ' ', $question)), 80),
            'consent_at' => now(),
        ]);

        $this->ask($conversation, $question);

        return $conversation;
    }

    /**
     * Enregistre la question et lance son traitement.
     *
     * @throws AssistantException question refusée (tour en cours, limite atteinte)
     */
    public function ask(AssistantConversation $conversation, string $question): void
    {
        if ($conversation->questionCount() >= $this->maxQuestions()) {
            throw new AssistantException(__('assistant.limit_reached'));
        }

        $transcript = $conversation->transcript;
        $transcript[] = ['role' => 'user', 'text' => $question, 'at' => now()->toIso8601String()];

        // Un seul tour à la fois : la mise à jour échoue si un tour est déjà en cours
        $updated = AssistantConversation::whereKey($conversation->id)
            ->where('status', '!=', 'processing')
            ->update([
                'transcript' => json_encode($transcript),
                'status' => 'processing',
                'error' => null,
                'last_message_at' => now(),
            ]);
        if (! $updated) {
            throw new AssistantException(__('assistant.busy'));
        }

        $conversation->refresh();
        ProcessAssistantTurn::dispatch($conversation->id);
    }

    /** Relance la dernière question restée sans réponse. */
    public function retry(AssistantConversation $conversation): void
    {
        if ($conversation->status !== 'failed' || ! $this->pendingQuestion($conversation)) {
            throw new AssistantException(__('assistant.nothing_to_retry'));
        }

        $conversation->update(['status' => 'processing', 'error' => null]);
        ProcessAssistantTurn::dispatch($conversation->id);
    }

    /** Traite la question en attente (appelé par ProcessAssistantTurn). */
    public function runTurn(AssistantConversation $conversation): void
    {
        $question = $this->pendingQuestion($conversation);
        if ($conversation->status !== 'processing' || $question === null) {
            return;
        }

        try {
            [$messages, $answer, $tools] = $this->converse($conversation, $question);
        } catch (AssistantException $e) {
            Log::warning("Assistant IA (conversation {$conversation->id}) : {$e->getMessage()}", ['exception' => $e->getPrevious()]);
            $conversation->update(['status' => 'failed', 'error' => $e->getMessage()]);

            return;
        }

        $transcript = $conversation->transcript;
        $transcript[] = ['role' => 'assistant', 'text' => $answer, 'tools' => $tools, 'at' => now()->toIso8601String()];

        $conversation->update([
            'api_messages' => $messages,
            'transcript' => $transcript,
            'status' => 'idle',
            'error' => null,
            'last_message_at' => now(),
        ]);
    }

    /**
     * Boucle d'appels : renvoie l'historique complété, la réponse et les outils utilisés.
     *
     * @return array{0: array, 1: string, 2: list<string>}
     *
     * @throws AssistantException
     */
    private function converse(AssistantConversation $conversation, string $question): array
    {
        $toolbox = $this->toolbox($conversation);
        $system = Prompts::system($conversation->audience);
        $definitions = $toolbox->definitions();

        $messages = $conversation->api_messages;
        $messages[] = ['role' => 'user', 'content' => [[
            'type' => 'text',
            'text' => '<contexte>Date du jour : '.now()->toDateString()."</contexte>\n\n".$question,
        ]]];

        $maxRounds = (int) ($this->config['max_tool_rounds'] ?? 8);
        $used = [];

        for ($round = 0; $round <= $maxRounds; $round++) {
            $response = $this->client->send(['system' => $system, 'tools' => $definitions, 'messages' => $messages]);
            $content = array_map([$this, 'cleanBlock'], $response['content'] ?? []);
            $messages[] = ['role' => 'assistant', 'content' => $content];

            $stop = $response['stop_reason'] ?? null;
            if ($stop === 'refusal') {
                throw new AssistantException(__('assistant.errors.refusal'));
            }
            if ($stop === 'max_tokens') {
                throw new AssistantException(__('assistant.errors.too_long'));
            }

            $calls = array_values(array_filter($content, fn ($b) => ($b['type'] ?? null) === 'tool_use'));
            if ($stop !== 'tool_use' || ! $calls) {
                $text = trim(implode("\n\n", array_column(
                    array_filter($content, fn ($b) => ($b['type'] ?? null) === 'text'), 'text')));
                if ($text === '') {
                    throw new AssistantException(__('assistant.errors.empty'));
                }

                return [$messages, $text, array_values(array_unique($used))];
            }

            $results = [];
            foreach ($calls as $call) {
                $used[] = $call['name'];
                $results[] = $this->runTool($toolbox, $call, $round === $maxRounds - 1);
            }
            $messages[] = ['role' => 'user', 'content' => $results];
        }

        throw new AssistantException(__('assistant.errors.too_many_steps'));
    }

    private function runTool(Toolbox $toolbox, array $call, bool $last): array
    {
        $result = ['type' => 'tool_result', 'tool_use_id' => $call['id']];

        try {
            $output = $toolbox->call($call['name'], (array) ($call['input'] ?? []));
            $text = json_encode($output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        } catch (ToolInputException $e) {
            $text = $e->getMessage();
            $result['is_error'] = true;
        }

        if ($last) {
            $text .= "\n\n(Dernier appel d'outil autorisé pour cette question : réponds maintenant avec les informations disponibles.)";
        }

        return $result + ['content' => $text];
    }

    /** Champs vides retirés ; les blocs de réflexion sont renvoyés tels quels. */
    private function cleanBlock(array $block): array
    {
        if (in_array($block['type'] ?? null, ['thinking', 'redacted_thinking'], true)) {
            return $block;
        }

        return array_filter($block, fn ($value) => $value !== null);
    }

    private function toolbox(AssistantConversation $conversation): Toolbox
    {
        $class = $conversation->audience === 'recruiter' ? RecruiterTools::class : CandidateTools::class;

        return app()->make($class, ['user' => $conversation->user]);
    }

    private function pendingQuestion(AssistantConversation $conversation): ?string
    {
        $last = collect($conversation->transcript)->last();

        return ($last['role'] ?? null) === 'user' ? $last['text'] : null;
    }
}
