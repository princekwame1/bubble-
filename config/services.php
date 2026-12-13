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

    'paystack' => [
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        // Paystack needs an email; customers without one get <phone>@this-domain.
        'email_domain' => env('PAYSTACK_EMAIL_DOMAIN', 'customers.bubblegungh.com'),
    ],

    'texttango' => [
        'token' => env('TEXTTANGO_TOKEN'),
        'sender' => env('TEXTTANGO_SENDER', 'FrenchDoxa'),
        // Sender ID for sign-in codes; must be confirmed for OTP in TextTango. Defaults to the sender above.
        'otp_sender' => env('TEXTTANGO_OTP_SENDER'),
        'base_url' => env('TEXTTANGO_BASE_URL', 'https://app.texttango.com/api/v2'),
        'send_path' => env('TEXTTANGO_SEND_PATH', 'campaigns'),
        // Comma-separated numbers that get a text for every new order, e.g. 0241234567
        'admin_phone' => env('TEXTTANGO_ADMIN_PHONE'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
