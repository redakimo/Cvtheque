<?php

return [
    'title' => 'Détail de la compatibilité',
    'score' => 'Compatibilité',
    'disclaimer' => 'Indicateur d\'aide à la lecture calculé à partir des informations déclarées. Il ne classe ni n\'écarte aucune candidature : la décision revient au recruteur.',
    'not_evaluated' => 'Non évalué',
    'not_evaluated_hint' => 'Critère non évalué : il est exclu du calcul et les poids des autres critères sont ramenés à 100 %.',
    'weight' => 'poids :weight %',
    'legacy' => 'Score calculé avec l\'ancienne version du matching (sans explication détaillée).',

    'criteria' => [
        'skills' => 'Compétences',
        'experience' => 'Expérience',
        'location' => 'Localisation',
        'availability' => 'Disponibilité',
        'salary' => 'Rémunération',
    ],

    'skills' => [
        'no_job_skills' => 'L\'offre ne précise aucune compétence.',
        'summary' => ':matched compétence(s) sur :total demandées.',
        'matched' => 'Déclarées',
        'implied' => 'Déduites',
        'implied_via' => ':skill (via :via)',
        'implied_hint' => 'Compétence déduite d\'une compétence déclarée : elle compte pour moitié.',
        'missing_required' => 'Obligatoires manquantes',
        'missing_optional' => 'Souhaitées manquantes',
    ],

    'experience' => [
        'no_requirement' => 'L\'offre ne fixe pas d\'expérience minimale (profil : :years an(s)).',
        'meets' => ':years an(s) d\'expérience pour :required demandé(s).',
        'below' => ':years an(s) d\'expérience pour :required demandé(s).',
    ],

    'location' => [
        'remote' => 'Poste en télétravail complet.',
        'no_job_city' => 'L\'offre ne précise pas de ville.',
        'same_city' => 'Candidat basé à :city.',
        'relocation' => 'Candidat ouvert à une mobilité vers :city.',
        'no_candidate_location' => 'Le profil n\'indique pas de localisation.',
        'same_country' => 'Même pays, autre ville que :city.',
        'other_country' => 'Candidat basé hors de :country, sans mobilité déclarée.',
    ],

    'availability' => [
        'unknown' => 'Disponibilité non renseignée.',
        'immediate' => 'Disponible immédiatement.',
        '1_month' => 'Disponible sous 1 mois.',
        '2_months' => 'Disponible sous 2 mois.',
        '3_months' => 'Disponible sous 3 mois.',
        'not_available' => 'Indique ne pas être disponible actuellement.',
    ],

    'salary' => [
        'no_candidate_salary' => 'Le profil n\'indique pas de prétentions salariales.',
        'no_job_salary' => 'L\'offre n\'indique pas de rémunération.',
        'hidden' => 'Rémunération de l\'offre non publiée : critère non détaillé.',
        'different_units' => 'Devise ou période différentes : comparaison impossible.',
        'within' => 'Prétentions compatibles avec la fourchette de l\'offre.',
        'above' => 'Prétentions supérieures de :gap % au maximum de l\'offre.',
        'above_negotiable' => 'Prétentions supérieures de :gap % au maximum de l\'offre (négociables).',
    ],
];
