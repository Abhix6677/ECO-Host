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

    'cocalc' => [
        'receiver_url'    => env('COCALC_RECEIVER_URL', 'http://localhost:9000'),
        'secret_key'      => env('COCALC_SECRET_KEY', 'REDACTED-CLUSTER-SECRET'),
        'timeout'         => (int) env('COCALC_TIMEOUT', 300),
        'connect_timeout' => (int) env('COCALC_CONNECT_TIMEOUT', 15),
    ],

    'ai' => [
        'base_url'    => env('AI_BASE_URL', 'https://api.openai.com/v1'),
        'api_key'     => env('AI_API_KEY', env('OPENAI_API_KEY')),
        'model'       => env('AI_MODEL_NAME', env('AI_DEFAULT_MODEL', 'gpt-4o-mini')),
        'is_enabled'  => env('AI_ENABLED', true),
        'timeout'     => (int) env('AI_TIMEOUT', 30),
        'temperature' => (float) env('AI_TEMPERATURE', 0.1),
    ],

];
