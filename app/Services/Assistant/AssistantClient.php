<?php

namespace App\Services\Assistant;

/**
 * Appel unique à l'API Messages. Isolé pour pouvoir le remplacer dans les tests.
 */
interface AssistantClient
{
    /**
     * @param  array{system: string, tools: array, messages: array}  $request
     * @return array réponse au format de l'API (content, stop_reason…), blocs
     *               tels que reçus pour pouvoir être renvoyés à l'identique
     *
     * @throws AssistantException
     */
    public function send(array $request): array;
}
