<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingRate extends Model
{
    protected $fillable = ['name', 'type', 'provinces', 'price', 'per_kilogram', 'free_from', 'active'];

    protected function casts(): array
    {
        return ['provinces' => 'array', 'active' => 'boolean'];
    }

    public function matches(?string $province): bool
    {
        return $this->type === 'pickup' || ($province !== null && (empty($this->provinces) || in_array($province, $this->provinces, true)));
    }

    public function charge(int $subtotal, int $grams): int
    {
        return $this->type === 'pickup' || ($this->free_from !== null && $subtotal >= $this->free_from)
            ? 0 : $this->price + intdiv($grams + 999, 1000) * $this->per_kilogram;
    }
}
