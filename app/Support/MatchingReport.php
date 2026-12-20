<?php

namespace App\Support;

use App\Services\MatchingService;

/**
 * Rapport de compatibilité lisible, à partir du résultat de
 * MatchingService::computeScore() : critère, note, poids, explication en
 * clair et compétences présentes, déduites ou manquantes. Utilisé par
 * l'assistant IA et par l'API de la skill.
 */
class MatchingReport
{
    public static function readable(array $result): array
    {
        $criteria = [];
        foreach ($result['details']['criteria'] as $key => $criterion) {
            $criteria[$key] = array_filter([
                'label' => __("matching.criteria.{$key}"),
                'weight' => $criterion['weight'] ?? MatchingService::WEIGHTS[$key] ?? null,
                'explanation' => __($criterion['reason']['key'], $criterion['reason']['params'] ?? []),
                'matched_skills' => $criterion['matched'] ?? null,
                'implied_skills' => isset($criterion['implied'])
                    ? array_map(fn ($i) => "{$i['skill']} (déduite de {$i['via']}, compte pour moitié)", $criterion['implied']) : null,
                'missing_required_skills' => $criterion['missing_required'] ?? null,
                'missing_optional_skills' => $criterion['missing_optional'] ?? null,
            ], fn ($v) => $v !== null);
            // Critère non évalué : note null, gardée pour le signaler
            $criteria[$key] = ['score' => $criterion['score']] + $criteria[$key];
        }

        return ['score' => $result['score'], 'criteria' => $criteria];
    }
}
