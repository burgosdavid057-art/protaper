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

    'groq' => [
        'key'   => env('GROQ_API_KEY'),
        // `llama-3.3-70b-versatile` ya no existe en Groq (sep-2026).
        'model' => env('GROQ_MODEL', 'openai/gpt-oss-120b'),
        // Solo para gpt-oss: low | medium | high.
        'reasoning_effort' => env('GROQ_REASONING_EFFORT', 'medium'),
        // Tokens por minuto del plan de Groq: una sola petición (texto +
        // max_tokens) no puede pasarse de esto. Plan gratuito: 8000.
        'tpm' => (int) env('GROQ_TPM', 8000),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
