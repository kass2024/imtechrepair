<?php

return [
    'timezone' => 'Africa/Johannesburg',
    'provinces' => ['Eastern Cape', 'Free State', 'Gauteng', 'KwaZulu-Natal', 'Limpopo', 'Mpumalanga', 'Northern Cape', 'North West', 'Western Cape'],
    'business' => [
        'name' => env('APP_NAME', 'IMTECHREPAIR'), 'email' => 'info@imtechrepair.com', 'secondary_email' => 'i.mtechrepair@outlook.com', 'owner_email' => 'info@imtechrepair.com', 'phone' => '+27 65 956 2513', 'whatsapp' => '27659562513',
        'social_instagram' => 'https://www.instagram.com/i.mtechrepair/',
        'hours' => '', 'address' => '129 Longmarket Street, Cape Town City Centre, Cape Town', 'callout_fee' => '45000',
        'callout_terms' => 'The call-out fee covers technician travel. Labour and parts are quoted separately for your approval.',
        'announcement' => 'Computer accessories and repairs in Cape Town',
        'currency' => 'ZAR', 'symbol' => 'R', 'tax_bps' => '0', 'logo' => 'images/branding/im-tech-repair-logo.webp', 'cod' => '0', 'bank' => '0', 'bank_instructions' => '',
        'primary' => '#202124', 'secondary' => '#75520A', 'accent' => '#D5AA2F', 'promotion' => '#E6BF58',
    ],
    'default_map_coordinates' => '-33.92432,18.42158',
    'contact_recipient' => env('STORE_CONTACT_RECIPIENT') ?: 'info@imtechrepair.com',
    'payments' => [
        'payfast' => [
            'enabled' => (bool) env('PAYFAST_ENABLED', false),
            'sandbox' => (bool) env('PAYFAST_SANDBOX', true),
            'merchant_id' => env('PAYFAST_MERCHANT_ID'),
            'merchant_key' => env('PAYFAST_MERCHANT_KEY'),
            'passphrase' => env('PAYFAST_PASSPHRASE'),
        ],
    ],
    'single_owner' => env('STORE_SINGLE_OWNER', true),
    'require_staff_mfa' => env('STORE_REQUIRE_STAFF_MFA', false),
];
