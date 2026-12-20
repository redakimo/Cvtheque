<?php

namespace App\Services\Assistant;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\RateLimitException;
use GuzzleHttp\Client as GuzzleClient;

class AnthropicAssistantClient implements AssistantClient
{
    private ?Client $client = null;

    public function __construct(private readonly array $config = [])
    {
    }

    public function send(array $request): array
    {
        try {
            $message = $this->client()->beta->messages->create(
                model: $this->config['model'] ?? 'claude-opus-5-5',
                maxTokens: (int) ($this->config['max_tokens'] ?? 16000),
                system: $request['system'],
                tools: $request['tools'],
                messages: $request['messages'],
                // Réflexion toujours active sur ce modèle ; un bloc de réflexion qui
                // ne correspondrait plus à l'historique est ignoré au lieu d'une erreur 400.
                thinking: ['type' => 'adaptive', 'blockBinding' => ['prefixMismatchBehavior' => 'drop_block']],
                outputConfig: ['effort' => $this->config['effort'] ?? 'medium'],
                // L'historique ne fait que s'allonger : le préfixe est mis en cache
                cacheControl: ['type' => 'ephemeral'],
                betas: ['thinking-binding-controls-2026-08-01', 'server-side-fallback-2026-07-01'],
                // En cas de refus par les filtres de sécurité, relance sur un modèle de repli
                fallbacks: 'default',
            );
        } catch (AuthenticationException $e) {
            throw new AssistantException("L'assistant est mal configuré (clé d'API refusée).", previous: $e);
        } catch (RateLimitException $e) {
            throw new AssistantException("L'assistant est très sollicité. Réessayez dans quelques minutes.", previous: $e);
        } catch (APIStatusException $e) {
            throw new AssistantException("L'assistant a rencontré une erreur. Réessayez plus tard.", previous: $e);
        } catch (APIConnectionException $e) {
            throw new AssistantException("L'assistant ne répond pas. Réessayez plus tard.", previous: $e);
        }

        // Format de l'API (snake_case) : renvoyé tel quel au tour suivant
        return json_decode(json_encode($message), true);
    }

    private function client(): Client
    {
        return $this->client ??= new Client(
            apiKey: $this->config['api_key'] ?? null,
            requestOptions: [
                'transporter' => new GuzzleClient(['timeout' => (float) ($this->config['timeout'] ?? 180)]),
                'maxRetries' => 2,
            ],
        );
    }
}
