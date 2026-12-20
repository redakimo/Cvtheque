<?php

namespace App\Support;

use App\Models\Skill;
use Illuminate\Support\Str;

/**
 * Normalisation des noms de compétences (config/skills.php).
 *
 * Une compétence est identifiée par sa clé normalisée : « Tailwind CSS »,
 * « TailwindCSS » et « tailwind-css » désignent la même ligne de la table skills.
 */
class SkillCatalog
{
    /** @var array<string, string>|null clé d'alias => nom canonique */
    private static ?array $aliases = null;

    /** @var array<string, list<string>>|null clé => clés impliquées (directement) */
    private static ?array $implies = null;

    /** Minuscules, sans accents, sans espaces ni ponctuation (sauf # et +). */
    public static function key(string $name): string
    {
        return preg_replace('/[^a-z0-9#+]/', '', Str::lower(Str::ascii($name))) ?? '';
    }

    /** Nom canonique d'une compétence saisie librement. */
    public static function canonicalName(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');

        return self::aliases()[self::key($name)] ?? $name;
    }

    /** Compétence correspondante, créée sous son nom canonique si elle n'existe pas. */
    public static function resolve(string $name, array $attributes = []): Skill
    {
        $canonical = self::canonicalName($name);

        return Skill::firstOrCreate(
            ['normalized_key' => self::key($canonical)],
            ['name' => $canonical] + $attributes
        );
    }

    /**
     * Clés impliquées par un ensemble de clés (fermeture transitive), avec pour
     * chacune la compétence d'origine : ['php' => 'laravel', 'javascript' => 'react'].
     *
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    public static function impliedBy(array $keys): array
    {
        $implied = [];
        $queue = array_map(fn ($k) => [$k, $k], $keys);

        while ($queue) {
            [$key, $origin] = array_shift($queue);
            foreach (self::implies()[$key] ?? [] as $target) {
                if (! isset($implied[$target]) && ! in_array($target, $keys, true)) {
                    $implied[$target] = $origin;
                    $queue[] = [$target, $origin];
                }
            }
        }

        return $implied;
    }

    /**
     * Clés des compétences qui impliquent au moins une des clés données
     * (ex. ['php'] → ['laravel', 'symfony']). Sert au préfiltre du matching.
     *
     * @param  list<string>  $keys
     * @return list<string>
     */
    public static function implying(array $keys): array
    {
        $result = [];
        foreach (array_keys(self::implies()) as $candidate) {
            if (array_intersect(array_keys(self::impliedBy([$candidate])), $keys)) {
                $result[] = $candidate;
            }
        }

        return array_values(array_diff($result, $keys));
    }

    /** Pour les tests : relire la configuration. */
    public static function flush(): void
    {
        self::$aliases = self::$implies = null;
    }

    private static function aliases(): array
    {
        if (self::$aliases === null) {
            self::$aliases = [];
            // Un nom canonique est son propre alias : « Tailwind CSS » → « TailwindCSS »
            $canonicals = array_merge(
                array_values(config('skills.aliases', [])),
                array_keys(config('skills.implies', [])),
                array_merge(...array_values(config('skills.implies', [])) ?: [[]]),
            );
            foreach ($canonicals as $canonical) {
                self::$aliases[self::key($canonical)] = $canonical;
            }
            foreach (config('skills.aliases', []) as $alias => $canonical) {
                self::$aliases[self::key($alias)] = $canonical;
            }
        }

        return self::$aliases;
    }

    private static function implies(): array
    {
        if (self::$implies === null) {
            self::$implies = [];
            foreach (config('skills.implies', []) as $skill => $targets) {
                self::$implies[self::key(self::canonicalName($skill))] = array_map(
                    fn ($t) => self::key(self::canonicalName($t)),
                    $targets
                );
            }
        }

        return self::$implies;
    }
}
