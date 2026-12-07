<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function items(Request $request): array
    {
        $guest = $request->session()->get('guest_cart', []);
        if (! $request->user()) {
            return $guest;
        }

        if ($guest) {
            $items = $this->write($request, function ($items) use ($guest) {
                foreach ($guest as $key => $quantity) {
                    if (isset($items[$key]) || count($items) < 40) {
                        $items[$key] = min(50, ($items[$key] ?? 0) + $quantity);
                    }
                }

                return $items;
            });
            $request->session()->forget('guest_cart');

            return $items;
        }

        return Cart::where('user_id', $request->user()->id)->value('items') ?? [];
    }

    public function update(Request $request, string $key, int $quantity, bool $add = false): void
    {
        $this->items($request);
        $this->write($request, function (array $items) use ($key, $quantity, $add) {
            if ($quantity === 0 && ! $add) {
                unset($items[$key]);

                return $items;
            }
            $quantity += $add ? ($items[$key] ?? 0) : 0;
            if (! isset($items[$key]) && count($items) >= 40) {
                throw ValidationException::withMessages(['cart' => 'Your cart can hold up to 40 different items.']);
            }
            $this->lines([$key => $quantity]);
            $items[$key] = $quantity;

            return $items;
        });
    }

    public function consume(Request $request, array $purchased): void
    {
        $this->write($request, function (array $items) use ($purchased) {
            foreach ($purchased as $key => $quantity) {
                $remaining = ($items[$key] ?? 0) - $quantity;
                if ($remaining > 0) {
                    $items[$key] = $remaining;
                } else {
                    unset($items[$key]);
                }
            }

            return $items;
        });
    }

    private function write(Request $request, callable $apply): array
    {
        if (! $request->user()) {
            $items = $apply($request->session()->get('guest_cart', []));
            $request->session()->put('guest_cart', $items);

            return $items;
        }

        return DB::transaction(function () use ($request, $apply) {
            $user = $request->user();
            $user->newQuery()->lockForUpdate()->findOrFail($user->id);
            $cart = Cart::firstOrNew(['user_id' => $user->id]);
            $items = $apply($cart->items ?? []);
            $cart->items = $items;
            $cart->save();

            return $items;
        }, 3);
    }

    public function lines(array $items, bool $lock = false, bool $strict = true): array
    {
        $keys = array_keys($items);
        $ids = array_unique(array_map(fn ($key) => (int) explode(':', $key)[0], $keys));
        $products = Product::query()->whereIn('id', $ids)->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())->with('images')->get()->keyBy('id');
        $variants = ProductVariant::whereIn('product_id', $ids)->orderBy('id')
            ->when($lock, fn ($query) => $query->lockForUpdate())->get()->groupBy('product_id');

        $lines = [];
        foreach ($items as $key => $quantity) {
            [$id, $variantId] = array_pad(explode(':', $key), 2, 0);
            $product = $products->get((int) $id);
            $options = $variants->get((int) $id, collect());
            $variant = $options->firstWhere('id', (int) $variantId);
            $valid = $product?->active && $product->price !== null && ($options->isEmpty() ? ! $variantId : $variant?->active);
            $available = $valid && $quantity >= 1 && $quantity <= 50 && ($variant?->stock ?? $product->stock) >= $quantity;

            if ($strict && ! $available) {
                throw ValidationException::withMessages(['cart' => ($product?->name ?? 'An item').' is unavailable in the selected quantity. Update your cart to continue.']);
            }
            $price = $valid ? ($variant?->price ?? $product->current_price) : 0;
            $lines[$key] = compact('product', 'variant', 'quantity', 'price', 'available');
        }

        return $lines;
    }
}
