<?php

namespace App\Services;

use App\Models\Order;
use App\Support\Money;
use App\Support\StoreSettings;
use Illuminate\Support\Facades\Http;

class PayfastGateway
{
    public function enabled(): bool
    {
        return config('store.payments.payfast.enabled') && config('store.payments.payfast.merchant_id')
            && config('store.payments.payfast.merchant_key') && config('store.payments.payfast.passphrase')
            && app(StoreSettings::class)->get('currency') === 'ZAR';
    }

    private function host(): string
    {
        return config('store.payments.payfast.sandbox') ? 'sandbox.payfast.co.za' : 'www.payfast.co.za';
    }

    public function form(Order $order): array
    {
        $fields = [
            'merchant_id' => config('store.payments.payfast.merchant_id'),
            'merchant_key' => config('store.payments.payfast.merchant_key'),
            'return_url' => route('orders.show', $order->public_token),
            'cancel_url' => route('orders.show', $order->public_token),
            'notify_url' => route('payfast.notify'),
            'email_address' => $order->email,
            'm_payment_id' => $order->reference,
            'amount' => Money::decimal($order->total),
            'item_name' => 'Order '.$order->reference,
        ];
        $fields['signature'] = $this->signature($this->encode($fields));

        return ['action' => 'https://'.$this->host().'/eng/process', 'fields' => $fields];
    }

    public function encode(array $fields, bool $keepEmpty = false): string
    {
        unset($fields['signature']);

        return http_build_query(array_filter(array_map(fn ($value) => trim((string) $value), $fields),
            fn ($value) => $keepEmpty || $value !== ''), '', '&', PHP_QUERY_RFC1738);
    }

    private function signature(string $encoded): string
    {
        return md5($encoded.'&passphrase='.urlencode(trim((string) config('store.payments.payfast.passphrase'))));
    }

    public function verifiesSignature(array $fields): bool
    {
        return isset($fields['signature']) && hash_equals($this->signature($this->encode($fields, true)), $fields['signature']);
    }

    public function trustedSource(?string $ip): bool
    {
        $hosts = config('store.payments.payfast.sandbox') ? ['sandbox.payfast.co.za']
            : ['www.payfast.co.za', 'w1w.payfast.co.za', 'w2w.payfast.co.za', 'api.payfast.co.za'];
        foreach ($hosts as $host) {
            if (in_array($ip, gethostbynamel($host) ?: [], true)) {
                return true;
            }
        }

        return false;
    }

    public function confirms(array $fields): bool
    {
        $response = Http::withOptions(['allow_redirects' => false])->connectTimeout(4)->timeout(10)
            ->withBody($this->encode($fields, true), 'application/x-www-form-urlencoded')
            ->post('https://'.$this->host().'/eng/query/validate');

        return $response->successful() && trim($response->body()) === 'VALID';
    }
}
