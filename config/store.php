<?php

return [
    'timezone' => 'Africa/Johannesburg',
    'provinces' => ['Eastern Cape', 'Free State', 'Gauteng', 'KwaZulu-Natal', 'Limpopo', 'Mpumalanga', 'Northern Cape', 'North West', 'Western Cape'],
    'business' => [
        'name' => env('APP_NAME', 'IMTECHREPAIR'), 'email' => '', 'owner_email' => '', 'phone' => '', 'whatsapp' => '',
        'hours' => '', 'address' => '', 'callout_fee' => '45000',
        'callout_terms' => 'The call-out fee covers technician travel. Labour and parts are quoted separately for your approval.',
        'announcement' => 'Electronics and expert IT support in South Africa',
        'currency' => 'ZAR', 'symbol' => 'R', 'tax_bps' => '0', 'logo' => '', 'cod' => '0', 'bank' => '0', 'bank_instructions' => '',
        'primary' => '#0F172A', 'secondary' => '#2563EB', 'accent' => '#059669', 'promotion' => '#F97316',
    ],
    'payments' => [
        'payfast' => [
            'enabled' => (bool) env('PAYFAST_ENABLED', false),
            'sandbox' => (bool) env('PAYFAST_SANDBOX', true),
            'merchant_id' => env('PAYFAST_MERCHANT_ID'),
            'merchant_key' => env('PAYFAST_MERCHANT_KEY'),
            'passphrase' => env('PAYFAST_PASSPHRASE'),
        ],
    ],
    'require_staff_mfa' => env('STORE_REQUIRE_STAFF_MFA', true),
];
