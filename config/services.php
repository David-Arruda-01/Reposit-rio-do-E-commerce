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
    'mercadopago' => [
        'mode' => env('MERCADO_PAGO_MODE', 'sandbox'),
        'public_key' => env('MERCADO_PAGO_PUBLIC_KEY'),
        'access_token' => env('MERCADO_PAGO_ACCESS_TOKEN'),
        'platform_fee_percentage' => env('MERCADO_PAGO_PLATFORM_FEE_PERCENTAGE', 5),
        'webhook_secret' => env('MERCADO_PAGO_WEBHOOK_SECRET'),
        'client_id' => env('MERCADO_PAGO_CLIENT_ID'),
        'client_secret' => env('MERCADO_PAGO_CLIENT_SECRET'),
        'oauth_use_pkce' => env('MERCADO_PAGO_OAUTH_USE_PKCE', true),
        'oauth_redirect_uri' => env('MERCADO_PAGO_OAUTH_REDIRECT_URI'),
        'oauth_success_redirect_url' => env('MERCADO_PAGO_OAUTH_SUCCESS_REDIRECT_URL', env('APP_URL')),
        'oauth_authorization_url' => env(
            'MERCADO_PAGO_OAUTH_AUTHORIZATION_URL',
            'https://auth.mercadopago.com/authorization'
        ),
        'oauth_token_url' => env(
            'MERCADO_PAGO_OAUTH_TOKEN_URL',
            'https://api.mercadopago.com/oauth/token'
        ),
    ],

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

];
