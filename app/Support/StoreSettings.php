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
            config('store.business'),
            DB::table('settings')->pluck('value', 'key')->all(),
        );
    }

    public function save(array $values): void
    {
        $rows = [];
        foreach (array_intersect_key($values, config('store.business')) as $key => $value) {
            $rows[] = ['key' => $key, 'value' => $value ?? ''];
        }
        if ($rows) {
            DB::table('settings')->upsert($rows, ['key'], ['value']);
        }
        $this->values = null;
    }

    public function whatsapp(string $message): ?string
    {
        return $this->get('whatsapp') === '' ? null
            : 'https://wa.me/'.preg_replace('/\D/', '', $this->get('whatsapp')).'?text='.rawurlencode($message);
    }

    public function colors(): string
    {
        $names = ['primary' => 'primary', 'secondary' => 'secondary', 'accent' => 'accent', 'promotion' => 'promotion'];
        $result = [];
        foreach ($names as $key => $token) {
            $value = $this->get($key);
            if (preg_match('/^#[A-F0-9]{6}$/i', $value)) {
                $result[] = "--color-{$token}:{$value}";
            }
        }

        return implode(';', $result);
    }
}
