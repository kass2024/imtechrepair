<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['product_id', 'product_variant_id', 'name', 'sku', 'unit_price', 'quantity'];
}
