<?php

return [
    // Environment: 'sandbox' or 'production'
    'environment' => env('MPESA_ENVIRONMENT', 'sandbox'),

    // API credentials
    'consumer_key' => env('MPESA_CONSUMER_KEY', ''),
    'consumer_secret' => env('MPESA_CONSUMER_SECRET', ''),

    // Shortcode and passkey for STK Push
    'shortcode' => env('MPESA_SHORTCODE', ''),
    'passkey' => env('MPESA_PASSKEY', ''),

    // Base callback URL used by STK push; business-specific suffix can be appended
    'callback_url' => env('MPESA_CALLBACK_URL', ''),

    // Optional fields for advanced operations (B2C, reversals, etc.)
    'initiator_name' => env('MPESA_INITIATOR_NAME', ''),
    'security_credential' => env('MPESA_SECURITY_CREDENTIAL', ''),
];
