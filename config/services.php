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

    // Qué modelo responde: 'claude' (Anthropic) o 'groq'. Por defecto Groq, para
    // que una instancia sin ANTHROPIC_API_KEY siga como estaba.
    'ia' => [
        'proveedor' => env('IA_PROVEEDOR', 'groq'),
    ],

    'anthropic' => [
        'key'    => env('ANTHROPIC_API_KEY'),
        'model'  => env('ANTHROPIC_MODEL', 'claude-haiku-5-5'),
        // low | medium | high. Haiku 5.5 piensa siempre; esto decide cuánto.
        'effort' => env('ANTHROPIC_EFFORT', 'medium'),
        // Solo para claves de la organización que no están atadas a un workspace
        // (la API pide entonces `anthropic-workspace-id`). Vacío = no se manda.
        'workspace' => env('ANTHROPIC_WORKSPACE_ID'),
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
