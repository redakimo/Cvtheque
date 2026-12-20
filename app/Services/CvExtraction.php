<?php

namespace App\Services;

/**
 * Format commun des données extraites d'un CV, quel que soit l'analyseur.
 *
 * normalize() ne fait confiance à rien : la sortie d'un modèle de langage est
 * une donnée externe. Chaque champ est typé, borné et vérifié ; ce qui ne passe
 * pas est écarté plutôt que corrigé à l'aveugle.
 */
final class CvExtraction
{
    public const SKILL_LEVELS = ['beginner', 'intermediate', 'advanced', 'expert'];

    public const LANGUAGE_LEVELS = ['a1', 'a2', 'b1', 'b2', 'c1', 'c2', 'native'];

    private const MAX_ITEMS = ['skills' => 60, 'languages' => 10, 'educations' => 15, 'experiences' => 25];

    public static function empty(): array
    {
        return [
            'contact' => ['name' => null, 'email' => null, 'phone' => null, 'linkedin' => null],
            'headline' => null,
            'summary' => null,
            'skills' => [],
            'languages' => [],
            'educations' => [],
            'experiences' => [],
        ];
    }

    public static function normalize(array $data): array
    {
        $contact = is_array($data['contact'] ?? null) ? $data['contact'] : [];

        return [
            'contact' => [
                'name' => self::str($contact['name'] ?? null, 120),
                'email' => filter_var($contact['email'] ?? null, FILTER_VALIDATE_EMAIL) ?: null,
                'phone' => self::str($contact['phone'] ?? null, 30),
                'linkedin' => self::url($contact['linkedin'] ?? null),
            ],
            'headline' => self::str($data['headline'] ?? null, 255),
            'summary' => self::str($data['summary'] ?? null, 2000),
            'skills' => self::skills($data['skills'] ?? []),
            'languages' => self::languages($data['languages'] ?? []),
            'educations' => self::educations($data['educations'] ?? []),
            'experiences' => self::experiences($data['experiences'] ?? []),
        ];
    }

    private static function skills(mixed $items): array
    {
        $seen = [];
        $out = [];

        foreach (self::items($items, 'skills') as $item) {
            $name = self::str($item['name'] ?? null, 100);
            if ($name === null || isset($seen[mb_strtolower($name)])) {
                continue;
            }
            $seen[mb_strtolower($name)] = true;

            $out[] = [
                'name' => $name,
                'level' => self::enum($item['level'] ?? null, self::SKILL_LEVELS),
                'evidence' => self::str($item['evidence'] ?? null, 200),
            ];
        }

        return $out;
    }

    private static function languages(mixed $items): array
    {
        $seen = [];
        $out = [];

        foreach (self::items($items, 'languages') as $item) {
            $name = self::str($item['name'] ?? null, 100);
            if ($name === null || isset($seen[mb_strtolower($name)])) {
                continue;
            }
            $seen[mb_strtolower($name)] = true;

            $out[] = [
                'name' => $name,
                'level' => self::enum(is_string($item['level'] ?? null) ? strtolower($item['level']) : null, self::LANGUAGE_LEVELS),
            ];
        }

        return $out;
    }

    private static function educations(mixed $items): array
    {
        $out = [];

        foreach (self::items($items, 'educations') as $item) {
            $school = self::str($item['school'] ?? null, 255);
            $start = self::year($item['start_year'] ?? null);
            $end = self::year($item['end_year'] ?? null);

            // La table exige un établissement et une année de début
            if ($school === null || $start === null || ($end !== null && $end < $start)) {
                continue;
            }

            $out[] = [
                'school' => $school,
                'degree' => self::str($item['degree'] ?? null, 255),
                'field_of_study' => self::str($item['field_of_study'] ?? null, 255),
                'start_year' => $start,
                'end_year' => $end,
            ];
        }

        return $out;
    }

    private static function experiences(mixed $items): array
    {
        $out = [];

        foreach (self::items($items, 'experiences') as $item) {
            $company = self::str($item['company_name'] ?? null, 255);
            $position = self::str($item['position'] ?? null, 255);
            if ($company === null || $position === null) {
                continue;
            }

            $start = self::month($item['start_date'] ?? null);
            $current = ($item['current'] ?? false) === true;
            $end = $current ? null : self::month($item['end_date'] ?? null);
            if ($start !== null && $end !== null && $end < $start) {
                $end = null;
            }

            $out[] = [
                'company_name' => $company,
                'position' => $position,
                'location' => self::str($item['location'] ?? null, 255),
                // Sans date de début, l'expérience est affichée mais pas importable
                'start_date' => $start,
                'end_date' => $end,
                'current' => $current,
                'description' => self::str($item['description'] ?? null, 2000),
            ];
        }

        return $out;
    }

    private static function items(mixed $items, string $key): array
    {
        if (! is_array($items)) {
            return [];
        }

        return array_slice(array_values(array_filter($items, 'is_array')), 0, self::MAX_ITEMS[$key]);
    }

    private static function str(mixed $value, int $max): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $value = trim(preg_replace('/\s+/u', ' ', (string) $value) ?? '');

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    private static function enum(mixed $value, array $allowed): ?string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }

    private static function year(mixed $value): ?int
    {
        $year = is_numeric($value) ? (int) $value : null;

        return $year !== null && $year >= 1950 && $year <= (int) date('Y') + 6 ? $year : null;
    }

    /** Mois au format AAAA-MM, ramené au premier jour : « 2021-03 » => « 2021-03-01 ». */
    private static function month(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^((?:19|20)\d{2})-(0[1-9]|1[0-2])$/', $value, $m)) {
            return null;
        }

        $date = "{$m[1]}-{$m[2]}-01";

        return $date <= now()->addMonth()->format('Y-m-d') ? $date : null;
    }

    private static function url(mixed $value): ?string
    {
        $value = self::str($value, 255);

        return $value !== null && filter_var($value, FILTER_VALIDATE_URL) && str_starts_with($value, 'https://') ? $value : null;
    }
}
