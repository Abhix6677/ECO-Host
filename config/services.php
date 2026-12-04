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

    'google' => [
        // Google sign-in (Laravel Socialite). Leave empty until OAuth
        // credentials are created in Google Cloud Console; the login
        // button then shows an honest "not configured yet" message
        // instead of failing. Never commit real keys here.
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'razorpay' => [
        // Razorpay checkout (payment links + webhook). Leave empty
        // until Aarush creates keys in the Razorpay dashboard; with
        // no keys the payment page shows an honest "not configured"
        // state and checkout stays manual (admin confirms payment).
        // Never commit real keys here. Webhook secret is set on the
        // Razorpay webhook itself (dashboard > Settings > Webhooks).
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    'upi' => [
        // Direct UPI payments to EcoHost's own UPI ID (manual flow,
        // no gateway, no third-party account in the middle). The
        // customer pays from any UPI app, then submits the UTR /
        // transaction reference on the payment page; an admin verifies
        // it against the bank statement and marks the invoice paid.
        // Leave empty until the ID is set in .env; with no ID the
        // payment page keeps the honest "not configured" state.
        // The ID is a payment address shown to customers on the
        // payment-instructions page — it is not a secret — but it is
        // still read from the environment, never hardcoded in git.
        'id' => env('ECOHOST_UPI_ID'),
        'payee_name' => env('ECOHOST_UPI_PAYEE_NAME', 'EcoHost'),
    ],

    'cocalc' => [
        // NOTE: the cluster shared secret lives ONLY in config/ecohost.php
        // ('cluster_token', from COCALC_SECRET_KEY) with no default value.
        // Do not add a fallback secret here — authentication must fail
        // closed when no secret is configured.
        'receiver_url'    => env('COCALC_RECEIVER_URL', 'http://localhost:9000'),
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
