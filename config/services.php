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

    'formation_certificates' => [
        'public_url' => env('CERTIFICATE_PUBLIC_URL'),
    ],

    'judge0' => [
        'enabled' => env('JUDGE0_ENABLED', false),
        'api_key' => null,
        'url' => env('JUDGE0_URL', 'https://judge0-ce.p.rapidapi.com'),
    ],

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'mobile_money' => [
        'account_name' => env('MOBILE_MONEY_ACCOUNT_NAME', 'GauDev Academy'),
        'mpesa_number' => env('MOBILE_MONEY_MPESA_NUMBER', '+243 81 000 0000'),
        'airtel_number' => env('MOBILE_MONEY_AIRTEL_NUMBER', '+243 99 000 0000'),
        'orange_number' => env('MOBILE_MONEY_ORANGE_NUMBER', '+243 89 000 0000'),
        'africell_number' => env('MOBILE_MONEY_AFRICELL_NUMBER', '+243 90 000 0000'),
    ],

];
