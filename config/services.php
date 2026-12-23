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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'paystack' => [
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        'currency' => env('PAYSTACK_CURRENCY', 'NGN'),
    ],

    'boldsign' => [
        'api_key' => env('BOLDSIGN_API_KEY'),
        'template_id' => env('BOLDSIGN_TEMPLATE_ID'),
        'base_url' => env('BOLDSIGN_BASE_URL', 'https://api.boldsign.com'),
        'webhook_secret' => env('BOLDSIGN_WEBHOOK_SECRET'),
    ],

    'invoice' => [
        'due_days' => (int) env('INVOICE_DUE_DAYS', 7),
        'bank_name' => env('INVOICE_BANK_NAME', ''),
        'account_name' => env('INVOICE_ACCOUNT_NAME', 'Pinpoint Launchpad Ltd'),
        'account_number' => env('INVOICE_ACCOUNT_NUMBER', ''),
        'routing_or_swift' => env('INVOICE_ROUTING_OR_SWIFT', ''),
        'instructions' => env('INVOICE_PAYMENT_INSTRUCTIONS', 'Please reply to this email or contact support@pinpointlaunchpad.com to confirm your transfer and include the invoice number as your payment reference.'),
    ],

];
