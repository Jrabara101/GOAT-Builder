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

    'goat_payments' => [
        // Base URL of the payments-service (payments-service/, Node + @goatnetwork/agentkit).
        'url' => env('GOAT_PAYMENTS_URL', 'http://127.0.0.1:4402'),
        // Shared secret sent as "Authorization: Bearer <token>". Must match
        // PAYMENTS_SERVICE_TOKEN in payments-service/.env.
        'token' => env('GOAT_PAYMENTS_TOKEN'),
        // "simulated" keeps the existing in-DB balance transfer (default, zero setup).
        // "live" calls the payments-service for real x402 settlement + ERC-8004 identity.
        'mode' => env('GOAT_PAYMENTS_MODE', 'simulated'),
        'usdc_address' => env('GOAT_USDC_ADDRESS'),
    ],

];
