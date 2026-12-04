<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    'antibot' => [
        'driver' => env('ANTIBOT_DRIVER', 'tandha'),
        'enabled' => filter_var(env('ANTIBOT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'turnstile' => [
        'enabled' => filter_var(env('TURNSTILE_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'site_key' => env('TURNSTILE_SITE_KEY', ''),
        'secret_key' => env('TURNSTILE_SECRET_KEY', ''),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID', ''),
        'client_secret' => env('GOOGLE_CLIENT_SECRET', ''),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    'whatsapp' => [
        'sekayasa_number' => env('SEKAYASA_WHATSAPP_NUMBER', '628970864932'),
        'support_email' => env('TANDHA_SUPPORT_EMAIL', ''),
        'support_hours' => env('TANDHA_SUPPORT_HOURS', 'Senin – Sabtu, 08.30 – 17.30 WIB'),
    ],

    'support' => [
        'timezone' => env('TANDHA_SUPPORT_TIMEZONE', 'Asia/Jakarta'),
        'open_time' => env('TANDHA_SUPPORT_OPEN_TIME', '08:30'),
        'close_time' => env('TANDHA_SUPPORT_CLOSE_TIME', '17:30'),
        'open_days' => [1, 2, 3, 4, 5, 6],
        'hours_label' => env('TANDHA_SUPPORT_HOURS', 'Senin – Sabtu, 08.30 – 17.30 WIB'),
        'enforce_hours' => filter_var(env('TANDHA_SUPPORT_ENFORCE_HOURS', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY', ''),
        'client_key' => env('MIDTRANS_CLIENT_KEY', ''),
        'is_production' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN),
    ],

];
