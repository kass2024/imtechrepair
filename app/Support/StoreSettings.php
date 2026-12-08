<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class StoreSettings
{
    public const PERMISSIONS = ['dashboard', 'products', 'inventory', 'orders', 'payments', 'bookings',
        'messages', 'content', 'shipping', 'promotions', 'customers', 'reports', 'settings', 'users', 'audit'];

    private ?array $values = null;

    public function get(string $key): string
    {
        return $this->all()[$key] ?? '';
    }

    public function all(): array
    {
        return $this->values ??= array_replace(
            $this->defaults(),
            DB::table('settings')->pluck('value', 'key')->all(),
        );
    }

    private function defaults(): array
    {
        return config('store.business') + array_fill_keys(array_keys(config('storefront.social_profiles', [])), '');
    }

    public function save(array $values): void
    {
        $rows = [];
        foreach (array_intersect_key($values, $this->defaults()) as $key => $value) {
            $rows[] = ['key' => $key, 'value' => $value ?? ''];
        }
        if ($rows) {
            DB::table('settings')->upsert($rows, ['key'], ['value']);
        }
        $this->values = null;
    }

    public function contactEmails(): array
    {
        return array_values(array_unique(array_filter([$this->get('email'), $this->get('secondary_email')])));
    }

    public function socialUrl(string $network): ?string
    {
        $url = $this->get($network);

        return str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }

    public function whatsapp(string $message): ?string
    {
        return $this->get('whatsapp') === '' ? null
            : 'https://wa.me/'.preg_replace('/\D/', '', $this->get('whatsapp')).'?text='.rawurlencode($message);
    }

    public function directionsUrl(): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($this->mapDestination());
    }

    public function mapEmbedUrl(): string
    {
        return 'https://www.google.com/maps?q='.rawurlencode($this->mapDestination()).'&z=17&output=embed';
    }

    private function mapDestination(): string
    {
        $address = $this->get('address');

        return $address === config('store.business.address') ? config('store.default_map_coordinates') : $address;
    }

    public function colors(): string
    {
        $names = ['primary' => 'primary', 'secondary' => 'secondary', 'accent' => 'accent', 'promotion' => 'promotion'];
        $result = [];
        foreach ($names as $key => $token) {
            $value = $this->get($key);
            if (preg_match('/^#[A-F0-9]{6}$/i', $value)) {
                $result[] = "--color-{$token}:{$value}";
                if ($key === 'accent') {
                    $result[] = '--brand-on-accent:'.$this->textOn($value);
                }
            }
        }

        return implode(';', $result);
    }

    private function textOn(string $hex): string
    {
        [$r, $g, $b] = array_map(function (string $pair): float {
            $channel = hexdec($pair) / 255;

            return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));
        $luminance = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;

        return $luminance >= 0.179 ? '#000' : '#fff';
    }
}
