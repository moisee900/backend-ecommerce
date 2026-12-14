<?php

return [
    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'brevo' => [
        'api_key' => env('BREVO_API_KEY'),
        'api_url' => env('BREVO_API_URL', 'https://api.brevo.com/v3/smtp/email'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'maishapay' => [
        'merchant_id' => env('MAISHAPAY_MERCHANT_ID'),
        'env' => env('MAISHAPAY_ENV', 'sandbox'),
        'api_url' => env('MAISHAPAY_API_URL', 'https://marchand.maishapay.online/api'),
        'checkout_url' => env('MAISHAPAY_CHECKOUT_URL', 'https://marchand.maishapay.online/payment/vers1.0/merchant/checkout'),
        'public_key' => env('MAISHAPAY_PUBLIC_KEY'),
        'secret_key' => env('MAISHAPAY_SECRET_KEY'),
        'webhook_secret' => env('MAISHAPAY_WEBHOOK_SECRET'),
        // En production, cette URL doit être publique et accessible par MaishaPay.
        'callback_url' => env('MAISHAPAY_CALLBACK_URL'),
        'ca_bundle' => env('MAISHAPAY_CA_BUNDLE'),
        'timeout' => env('MAISHAPAY_TIMEOUT', 30),
    ],
];
