<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\ShippingRate;
use App\Support\Money;
use App\Support\StoreSettings;
use Illuminate\Validation\ValidationException;

class OrderTotals
{
    public function __construct(private StoreSettings $settings) {}

    public function calculate(array $lines, ?ShippingRate $rate, ?string $code, bool $lock = false): array
    {
        $subtotal = $weight = 0;
        foreach ($lines as $line) {
            $subtotal += $line['price'] * $line['quantity'];
            $weight += ($line['product']?->weight_grams ?? 0) * $line['quantity'];
        }
        $coupon = null;
        $discount = 0;
        if ($code !== null && $code !== '') {
            $coupon = Coupon::where('code', strtoupper(trim($code)))->when($lock, fn ($query) => $query->lockForUpdate())->first();
            if (! $coupon?->active || $coupon->expires_at?->isPast() || $subtotal < $coupon->minimum
                || ($coupon->max_uses !== null && $coupon->orders()->where('status', '!=', 'cancelled')->count() >= $coupon->max_uses)) {
                throw ValidationException::withMessages(['coupon' => 'This coupon is unavailable for the current cart.']);
            }
            $discount = min($subtotal, $coupon->type === 'percent'
                ? Money::portion($subtotal, $coupon->amount)
                : $coupon->amount);
        }
        $shipping = $rate?->charge($subtotal - $discount, $weight) ?? 0;
        $tax = Money::portion($subtotal - $discount + $shipping, (int) $this->settings->get('tax_bps'));
        $total = $subtotal - $discount + $shipping + $tax;

        return compact('subtotal', 'discount', 'shipping', 'tax', 'total', 'coupon');
    }
}
