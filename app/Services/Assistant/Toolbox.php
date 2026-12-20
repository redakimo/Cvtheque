<?php

namespace App\Services\Assistant;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Outils proposés à l'assistant, tous en lecture seule et limités à ce que
 * l'utilisateur connecté peut déjà voir dans l'application.
 */
abstract class Toolbox
{
    public function __construct(
        protected readonly User $user,
        protected readonly ProfileDigest $digest,
    ) {
    }

    /** Définitions au format de l'API (identiques d'un appel à l'autre). */
    abstract public function definitions(): array;

    /**
     * @return array résultat transmis au modèle (encodé en JSON)
     *
     * @throws ToolInputException entrée invalide ou ressource inaccessible
     */
    public function call(string $name, array $input): array
    {
        $method = 'tool'.Str::studly($name);
        $known = array_column($this->definitions(), 'name');
        if (! in_array($name, $known, true) || ! method_exists($this, $method)) {
            throw new ToolInputException("Outil inconnu : {$name}.");
        }

        return $this->{$method}($input);
    }

    /** Outil au schéma strict : tous les champs sont requis, null pour « non précisé ». */
    protected static function tool(string $name, string $description, array $properties = []): array
    {
        return [
            'name' => $name,
            'description' => $description,
            'input_schema' => [
                'type' => 'object',
                'properties' => (object) $properties,
                'required' => array_keys($properties),
                'additionalProperties' => false,
            ],
            'strict' => true,
        ];
    }

    protected static function nullable(string $type, string $description, array $extra = []): array
    {
        return ['type' => [$type, 'null'], 'description' => $description] + $extra;
    }

    protected static function limit(array $input, int $default, int $max): int
    {
        $limit = (int) ($input['limit'] ?? $default);

        return max(1, min($max, $limit ?: $default));
    }

    protected static function integer(array $input, string $key): int
    {
        if (! isset($input[$key]) || ! is_numeric($input[$key])) {
            throw new ToolInputException("Paramètre {$key} manquant ou invalide.");
        }

        return (int) $input[$key];
    }

    protected static function string(array $input, string $key, int $max = 100): ?string
    {
        $value = trim((string) ($input[$key] ?? ''));

        return $value === '' ? null : Str::limit($value, $max, '');
    }

    /** Recherche insensible à la casse, identique sous PostgreSQL et SQLite. */
    protected static function like(string $value): string
    {
        return '%'.Str::lower(str_replace(['%', '_', '\\'], '', $value)).'%';
    }
}
