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

    /** @var array<string, string>|null clés reconnues dans un texte (voir findIn) */
    private static ?array $known = null;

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

    /**
     * Compétences connues citées dans un texte libre (annonce d'emploi) :
     * clés normalisées des compétences de la base et des alias de la config.
     * Recherche par groupes de 1 à 3 mots, sans tenir compte de la casse ni
     * des accents. Les noms ambigus (« Go », « R », « .NET »…, voir
     * skills.ambiguous) ne sont retenus que s'ils portent leur ponctuation.
     *
     * @return list<string>
     */
    public static function findIn(string $text): array
    {
        $known = self::knownKeys();
        $ambiguous = array_flip(array_map(fn ($n) => self::key($n), config('skills.ambiguous', [])));

        $text = Str::lower(Str::ascii(html_entity_decode(strip_tags(str_replace('<', ' <', $text)))));
        $words = preg_split('/[^a-z0-9#+.]+/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        // Point final retiré, point initial gardé (« .net » ≠ « net »)
        $words = array_values(array_filter(array_map(fn ($w) => rtrim($w, '.'), $words), 'strlen'));

        $found = [];
        $count = count($words);
        for ($i = 0; $i < $count; $i++) {
            $gram = '';
            for ($n = 0; $n < 3 && $i + $n < $count; $n++) {
                $gram .= self::key($words[$i + $n]);
                // Nom ambigu : retenu seulement s'il est écrit avec sa ponctuation (« .NET »)
                $plainWord = $n === 0 && $words[$i] === $gram;
                if (isset($known[$gram]) && ! (isset($ambiguous[$gram]) && ($plainWord || $n > 0))) {
                    $found[$known[$gram]] = true;
                }
            }
        }

        return array_keys($found);
    }

    /** @return array<string, string> clé lue => clé canonique */
    private static function knownKeys(): array
    {
        if (self::$known !== null) {
            return self::$known;
        }

        $cache = [];
        foreach (Skill::query()->pluck('normalized_key') as $key) {
            if ($key) {
                $cache[$key] = $key;
            }
        }
        foreach (self::aliases() as $aliasKey => $canonical) {
            $cache[$aliasKey] = self::key($canonical);
        }

        return self::$known = $cache;
    }

    /**
     * Catalogue exporté pour la skill Agensi (references/skills-taxonomy.*) :
     * écritures reconnues (clé => nom canonique), implications directes entre
     * noms canoniques et noms ambigus.
     *
     * @return array{aliases: array<string, string>, implies: array<string, list<string>>, ambiguous: list<string>}
     */
    public static function taxonomy(): array
    {
        $aliases = self::aliases();
        ksort($aliases);

        $implies = [];
        foreach (config('skills.implies', []) as $skill => $targets) {
            $implies[self::canonicalName($skill)] = array_map(fn ($t) => self::canonicalName($t), $targets);
        }
        ksort($implies);

        return [
            'aliases' => $aliases,
            'implies' => $implies,
            'ambiguous' => array_values(config('skills.ambiguous', [])),
        ];
    }

    /** Pour les tests : relire la configuration. */
    public static function flush(): void
    {
        self::$aliases = self::$implies = self::$known = null;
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
