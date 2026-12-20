<?php

return [
    'nav' => [
        'candidate' => 'Conseiller carrière IA',
        'recruiter' => 'Assistant recrutement IA',
    ],

    'title' => [
        'candidate' => 'Conseiller carrière',
        'recruiter' => 'Assistant recrutement',
    ],

    'intro' => [
        'candidate' => 'Posez vos questions sur votre profil, les offres qui vous correspondent et les compétences à développer. Le conseiller consulte votre profil et les offres de la plateforme ; il ne modifie rien.',
        'recruiter' => 'Préparez votre présélection : relecture d\'offre, lecture des candidatures, comparaison de profils, questions d\'entretien. L\'assistant consulte vos offres et les profils partagés ; il ne modifie rien et ne décide pas à votre place.',
    ],

    'starters' => [
        'candidate' => [
            'Quelles compétences devrais-je développer en priorité pour les offres qui me correspondent ?',
            'Quelles offres de la plateforme correspondent le mieux à mon profil, et pourquoi ?',
            'Comment améliorer le titre et le résumé de mon profil ?',
            'Trouve des offres externes en télétravail adaptées à mon profil.',
        ],
        'recruiter' => [
            'Fais le point sur les candidatures reçues pour mes offres publiées.',
            'Relis ma dernière offre : est-elle claire et complète ?',
            'Quels profils correspondent à ma dernière offre, et sur quels critères ?',
            'Prépare des questions d\'entretien pour ma dernière offre.',
        ],
    ],

    'privacy' => [
        'candidate' => 'Vos questions et les informations professionnelles de votre profil (compétences, parcours, préférences, sans nom ni coordonnées) sont envoyées au service d\'IA Claude d\'Anthropic, hébergé hors du Maroc, pour produire les réponses. La conversation est conservée :days jours après le dernier message ; vous pouvez la supprimer à tout moment.',
        'recruiter' => 'Vos questions, vos offres et le profil professionnel des candidats ayant accepté cette analyse (sous une référence, sans nom ni coordonnées) sont envoyés au service d\'IA Claude d\'Anthropic, hébergé hors du Maroc, pour produire les réponses. La conversation est conservée :days jours après le dernier message ; vous pouvez la supprimer à tout moment.',
    ],
    'consent' => 'J\'accepte ce transfert pour cette conversation.',
    'consent_required' => 'Votre accord est nécessaire pour démarrer une conversation.',
    'disclaimer' => 'Réponses générées par IA, à vérifier. Les scores de compatibilité sont une aide à la lecture : ils ne classent ni n\'écartent personne.',

    'new' => 'Nouvelle conversation',
    'history' => 'Conversations',
    'empty_history' => 'Aucune conversation.',
    'placeholder' => 'Votre question…',
    'send' => 'Envoyer',
    'start' => 'Démarrer',
    'delete' => 'Supprimer',
    'delete_confirm' => 'Supprimer définitivement cette conversation ?',
    'deleted' => 'Conversation supprimée.',
    'thinking' => 'L\'assistant prépare sa réponse… (cela peut prendre une minute)',
    'retry' => 'Relancer',
    'back' => 'Toutes les conversations',
    'you' => 'Vous',
    'assistant' => 'Assistant',
    'consulted' => 'Consulté : :tools',
    'questions_left' => ':count question(s) restante(s) dans cette conversation.',

    'tools' => [
        'get_my_profile' => 'votre profil',
        'search_job_offers' => 'offres de la plateforme',
        'get_job_offer' => 'détail d\'offre',
        'search_external_jobs' => 'offres externes',
        'list_my_job_offers' => 'vos offres',
        'list_applications' => 'candidatures',
        'top_profiles_for_offer' => 'profils compatibles',
        'get_candidate_profile' => 'profil candidat',
    ],

    'disabled' => 'L\'assistant IA n\'est pas activé sur cette plateforme.',
    'busy' => 'L\'assistant traite déjà une question dans cette conversation.',
    'limit_reached' => 'Cette conversation a atteint le nombre maximal de questions : démarrez-en une nouvelle.',
    'nothing_to_retry' => 'Aucune question à relancer.',

    'errors' => [
        'generic' => 'L\'assistant n\'a pas pu répondre. Réessayez.',
        'refusal' => 'L\'assistant ne peut pas répondre à cette demande. Reformulez votre question.',
        'too_long' => 'La réponse était trop longue. Posez une question plus ciblée.',
        'empty' => 'L\'assistant n\'a pas produit de réponse. Réessayez.',
        'too_many_steps' => 'La question demandait trop de recherches. Posez une question plus ciblée.',
    ],

    // Consentement du candidat (formulaire de profil)
    'candidate_consent' => 'Autoriser l\'assistant IA des recruteurs à analyser mon profil professionnel',
    'candidate_consent_help' => 'Les recruteurs peuvent se faire aider par une IA (Claude, d\'Anthropic, hébergée hors du Maroc) pour lire les profils. Si vous l\'acceptez, votre profil professionnel lui est transmis sous une référence, sans nom ni coordonnées. Sinon, votre profil et vos candidatures restent consultables par les recruteurs, mais pas par l\'IA.',
];
