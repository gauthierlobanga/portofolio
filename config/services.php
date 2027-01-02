<?php

return [

    'broadcast_connection' => env('BROADCAST_CONNECTION', 'null'),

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

    'google' => [
        'client_id' => null,
        'client_secret' => null,
        'redirect' => null,
    ],

    'google_maps' => [
        'embed_api_key' => null,
    ],

    'google_analytics' => [
        'measurement_id' => env('GOOGLE_ANALYTICS_MEASUREMENT_ID'),
    ],

    'google_search_console' => [
        'site_url' => env('GOOGLE_SEARCH_CONSOLE_SITE_URL'),
        'client_email' => env('GOOGLE_SEARCH_CONSOLE_CLIENT_EMAIL'),
        'private_key' => env('GOOGLE_SEARCH_CONSOLE_PRIVATE_KEY'),
    ],

    'web_risk' => [
        'enabled' => false,
        'api_key' => env('GOOGLE_WEB_RISK_API_KEY'),
        'runtime_api_key' => null,
        'endpoint' => 'https://webrisk.googleapis.com/v1/uris:search',
        'user_requests_per_minute' => 30,
        'requests_per_minute' => 300,
    ],

    'github' => [
        'client_id' => null,
        'client_secret' => null,
        'redirect' => null,
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'twilio' => [
        'account_sid' => env('TWILIO_ACCOUNT_SID'),
        'auth_token' => env('TWILIO_AUTH_TOKEN'),
        'sms_from' => env('TWILIO_SMS_FROM'),
        'sms_messaging_service_sid' => env('TWILIO_MESSAGING_SERVICE_SID'),
        'whatsapp_from' => env('TWILIO_WHATSAPP_FROM'),
        'whatsapp_content_sid' => env('TWILIO_WHATSAPP_CONTENT_SID'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => null,
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'pusher_beams' => [
        'instance_id' => env('PUSHER_BEAMS_INSTANCE_ID'),
        'secret_key' => env('PUSHER_BEAMS_SECRET_KEY'),
    ],

    'formation_certificates' => [
        'public_url' => env('CERTIFICATE_PUBLIC_URL'),
    ],

    'judge0' => [
        'enabled' => env('JUDGE0_ENABLED', false),
        'api_key' => null,
        'url' => env('JUDGE0_URL', 'https://judge0-ce.p.rapidapi.com'),
    ],

    'project_estimate' => [
        'promotion_percent' => env('PROJECT_ESTIMATE_PROMOTION_PERCENT', 0),
    ],

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'mobile_money' => [
        'account_name' => env('MOBILE_MONEY_ACCOUNT_NAME', 'GauDev Academy'),
        'mpesa_number' => env('MOBILE_MONEY_MPESA_NUMBER', '+243 86 120 6189'),
        'airtel_number' => env('MOBILE_MONEY_AIRTEL_NUMBER', '+243 99 000 0000'),
        'orange_number' => env('MOBILE_MONEY_ORANGE_NUMBER', '+243 89 503 1546'),
        'africell_number' => env('MOBILE_MONEY_AFRICELL_NUMBER', '+243 90 315 0020'),
    ],

    'bootstrap_admin' => [
        'name' => env('GAUDEV_ADMIN_NAME'),
        'email' => env('GAUDEV_ADMIN_EMAIL'),
        'password' => env('GAUDEV_ADMIN_PASSWORD'),
    ],

];
