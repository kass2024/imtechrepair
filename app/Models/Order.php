<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = ['user_id', 'coupon_id', 'reference', 'public_token', 'checkout_token', 'name', 'email', 'phone', 'delivery', 'billing', 'shipping_name', 'shipping_type', 'currency', 'subtotal', 'discount', 'shipping', 'tax', 'total', 'status', 'tracking', 'owner_note', 'terms_version', 'terms_accepted_at', 'reservation_expires_at', 'stock_released_at'];

    protected function casts(): array
    {
        return ['delivery' => 'array', 'billing' => 'array', 'terms_accepted_at' => 'datetime', 'reservation_expires_at' => 'datetime', 'stock_released_at' => 'datetime'];
    }

    protected $hidden = ['checkout_token', 'owner_note'];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }
}
