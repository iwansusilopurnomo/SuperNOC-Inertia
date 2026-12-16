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

    'wa_gateway' => [
        'url' => env('WA_GATEWAY_URL', 'http://127.0.0.1:3005'),
        'secret' => env('WA_GATEWAY_SECRET', ''),
        'default_to' => env('WA_GATEWAY_TO_NUMBER', env('GOWA_TO_NUMBER')),
        'metro_reminder_recipients' => env('WA_METRO_REMINDER_NUMBERS', env('GOWA_METRO_REMINDER_NUMBERS', '+62 812-7272-7953, +62 838-0634-7718, +62 895-0944-1945, +62 856-4311-1309')),
    ],

    'gowa' => [
        'endpoint' => env('GOWA_API_ENDPOINT', 'http://192.168.69.97:3000'),
        'token' => env('GOWA_API_TOKEN'),
        'username' => env('GOWA_USERNAME', 'admin'),
        'password' => env('GOWA_PASSWORD', 'admin'),
        'to' => env('GOWA_TO_NUMBER'),
        'metro_reminder_recipients' => env('GOWA_METRO_REMINDER_NUMBERS', '+62 812-7272-7953, +62 838-0634-7718, +62 895-0944-1945, +62 856-4311-1309'),
    ],
];
