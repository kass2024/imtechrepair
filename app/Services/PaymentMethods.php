<?php

namespace App\Services;

use App\Support\StoreSettings;

class PaymentMethods
{
    public function __construct(private StoreSettings $settings, private PayfastGateway $payfast) {}

    public function available(): array
    {
        return array_filter([
            'payfast' => $this->payfast->enabled() ? 'Online payment via Payfast' : null,
            'cod' => $this->settings->get('cod') === '1' ? 'Pay on delivery or collection' : null,
            'bank' => $this->settings->get('bank') === '1' && $this->settings->get('bank_instructions') !== '' ? 'Bank transfer' : null,
        ]);
    }
}
