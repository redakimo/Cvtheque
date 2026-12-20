<?php

/*
|--------------------------------------------------------------------------
| Offres d'emploi externes
|--------------------------------------------------------------------------
|
| Seules des sources qui publient une API ouverte à des sites tiers sont
| branchées. Chaque source a ses conditions d'utilisation : elles sont
| rappelées ici et respectées par le code (fréquence d'appel, lien vers
| l'annonce d'origine, mention de la source).
|
| Aucune donnée personnelle n'est envoyée : seulement les mots-clés et le
| lieu saisis dans le formulaire de recherche.
|
*/

return [

    // Offres externes plus anciennes : supprimées par model:prune
    'retention_days' => (int) env('EXTERNAL_JOBS_RETENTION_DAYS', 30),

    'timeout' => 15,

    'sources' => [

        /*
         * Remotive : offres en télétravail, API publique sans clé.
         * Conditions (github.com/remotive-com/remote-jobs-api) : lien vers
         * l'annonce Remotive et mention de la source ; 4 appels par jour au
         * plus ; ne pas transmettre ces offres à d'autres sites (Google Jobs,
         * LinkedIn, Jooble…). D'où un import planifié toutes les 6 heures,
         * et aucune donnée structurée JobPosting sur ces offres.
         */
        'remotive' => [
            'enabled' => (bool) env('EXTERNAL_JOBS_REMOTIVE_ENABLED', false),
            'url' => 'https://remotive.com/api/remote-jobs',
            // Catégorie Remotive importée (slug), vide = toutes
            'category' => env('EXTERNAL_JOBS_REMOTIVE_CATEGORY', 'software-dev'),
        ],

        /*
         * Jooble : moteur d'offres couvrant le Maroc. Clé gratuite à demander
         * sur https://ma.jooble.org/api/about (une clé par pays). Offre
         * gratuite : 100 requêtes par jour et par clé. La recherche est faite
         * à la demande, mise en cache, et plafonnée par daily_limit.
         */
        'jooble' => [
            'api_key' => env('JOOBLE_API_KEY'),
            'url' => env('JOOBLE_API_URL', 'https://jooble.org/api/'),
            'default_location' => env('JOOBLE_DEFAULT_LOCATION', 'Maroc'),
            'daily_limit' => (int) env('JOOBLE_DAILY_LIMIT', 90),
            // Même recherche (mots-clés + lieu) : réutilisée pendant ce délai
            'cache_minutes' => (int) env('JOOBLE_CACHE_MINUTES', 360),
        ],
    ],
];
