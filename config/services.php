<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'elasticsearch' => [
        'host' => env('ELASTICSEARCH_HOST', 'localhost'),
        'port' => env('ELASTICSEARCH_PORT', 9200),
        'scheme' => env('ELASTICSEARCH_SCHEME', 'http'),
        'user' => env('ELASTICSEARCH_USER', ''),
        'password' => env('ELASTICSEARCH_PASSWORD', ''),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'linkedin-openid' => [
        'client_id' => env('LINKEDIN_CLIENT_ID'),
        'client_secret' => env('LINKEDIN_CLIENT_SECRET'),
        'redirect' => env('LINKEDIN_REDIRECT_URI'),
    ],

    /*
    | Analyse des CV par Claude (Anthropic). Désactivée par défaut : l'envoi d'un
    | CV vers une API hors du Maroc est un transfert de données personnelles à
    | l'étranger (loi 09-08). Ne l'activer qu'après validation juridique (CNDP) ;
    | le candidat doit en plus y consentir à chaque import.
    */
    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'cv_parser' => [
            'enabled' => (bool) env('CV_AI_PARSER_ENABLED', false),
            'model' => env('CV_AI_PARSER_MODEL', 'claude-opus-5-5'),
            'effort' => env('CV_AI_PARSER_EFFORT', 'medium'),
            'timeout' => (int) env('CV_AI_PARSER_TIMEOUT', 120),
            // Au-delà, le texte n'est pas envoyé (un CV fait rarement plus de 30 000 caractères)
            'max_chars' => (int) env('CV_AI_PARSER_MAX_CHARS', 60000),
        ],
        // Assistant conversationnel (conseiller carrière / assistant recrutement)
        'assistant' => [
            'enabled' => (bool) env('ASSISTANT_AI_ENABLED', false),
            'model' => env('ASSISTANT_AI_MODEL', 'claude-opus-5-5'),
            'effort' => env('ASSISTANT_AI_EFFORT', 'medium'),
            'max_tokens' => (int) env('ASSISTANT_AI_MAX_TOKENS', 16000),
            'timeout' => (int) env('ASSISTANT_AI_TIMEOUT', 180),
            // Appels d'outils par question, au-delà le tour s'arrête
            'max_tool_rounds' => (int) env('ASSISTANT_AI_MAX_TOOL_ROUNDS', 8),
            // Questions par conversation (l'historique est renvoyé à chaque appel)
            'max_questions' => (int) env('ASSISTANT_AI_MAX_QUESTIONS', 30),
            // Conversations supprimées après ce délai sans nouveau message
            'retention_days' => (int) env('ASSISTANT_AI_RETENTION_DAYS', 30),
        ],
    ],

];
