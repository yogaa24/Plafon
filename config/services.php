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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'customer_api' => [
        'key' => env('CUSTOMER_API_KEY'),
    ],

    'sso' => [
        'secret' => env('SSO_SECRET_KEY'),
    ],

    'portal_sso' => [
        'enabled' => (bool) env('PORTAL_SSO_ENABLED', false),
        'provider' => env('PORTAL_SSO_PROVIDER', 'https://portal.karismaerp.com'),
        'app_code' => env('PORTAL_SSO_APP_CODE', 'plafon_sales'),
        'launch_url' => env('PORTAL_SSO_LAUNCH_URL', env('APP_URL', 'https://plafon.karismaerp.com').'/sso/login'),
        'client_id' => env('PORTAL_SSO_CLIENT_ID', 'plafon_sales'),
        'client_secret' => env('PORTAL_SSO_CLIENT_SECRET'),
        'authorize_url' => env('PORTAL_SSO_AUTHORIZE_URL', env('PORTAL_SSO_PROVIDER', 'https://portal.karismaerp.com').'/sso/authorize'),
        'token_url' => env('PORTAL_SSO_TOKEN_URL', env('PORTAL_SSO_PROVIDER', 'https://portal.karismaerp.com').'/api/sso/token'),
        'callback_url' => env('PORTAL_SSO_CALLBACK_URL', env('APP_URL', 'https://plafon.karismaerp.com').'/sso/portal/callback'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
