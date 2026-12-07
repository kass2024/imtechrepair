<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Page;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Support\StoreSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Orders
{
    public const TRANSITIONS = [
        'pending_payment' => ['processing', 'cancelled'],
        'payment_confirmed' => ['processing', 'cancelled'],
        'processing' => ['packed', 'cancelled'],
        'packed' => ['shipped', 'ready_for_collection', 'cancelled'],
        'shipped' => ['out_for_delivery', 'delivered', 'returned'],
        'out_for_delivery' => ['delivered', 'returned'],
        'ready_for_collection' => ['delivered', 'cancelled'],
        'delivered' => ['returned'],
        'returned' => [],
        'cancelled' => [],
    ];

    public function __construct(
        private CartService $cart,
        private OrderTotals $totals,
        private StoreSettings $settings,
        private StoreNotifications $notifications,
        private PaymentMethods $methods,
    ) {}

    public function place(array $input, array $items, ?int $user, ?array $review = null): Order
    {
        return DB::transaction(function () use ($input, $items, $user, $review) {
            $prior = Order::where('checkout_token', $input['checkout_token'])->first();
            if ($prior) {
                return $prior;
            }
            if (! $items) {
                throw ValidationException::withMessages(['cart' => 'Add a product before checking out.']);
            }

            $currency = $this->settings->get('currency');
            $lines = $this->cart->lines($items, lock: true);
            $rate = ShippingRate::where('active', true)->lockForUpdate()->find($input['shipping_rate_id']);
            if (! $rate || ! $rate->matches($input['province'] ?? null)) {
                throw ValidationException::withMessages(['shipping_rate_id' => 'Choose a delivery method available for your province.']);
            }
            if ($rate->type === 'delivery' && empty($input['address'])) {
                throw ValidationException::withMessages(['address' => 'Enter a delivery address.']);
            }
            $delivery = $rate->type === 'pickup' ? [] : [
                'address' => $input['address'], 'town' => $input['town'], 'province' => $input['province'], 'postcode' => $input['postcode'],
            ];
            $totals = $this->totals->calculate($lines, $rate, $input['coupon'] ?? null, lock: true);
            if ($review !== null && ($review['deliveryMethod'] !== $rate->only(['id', 'name', 'type']) || $review['currency'] !== $currency)) {
                throw ValidationException::withMessages(['shipping_rate_id' => 'Delivery options or currency changed. Review your order again.']);
            }
            $termsVersion = $review !== null ? Page::checkoutTerms()?->version() : null;
            if ($review !== null && $termsVersion !== $review['termsVersion']) {
                throw ValidationException::withMessages(['terms_accepted' => 'The store terms changed. Review the updated terms before ordering.']);
            }
            if ($review && ($review['prices'] !== array_map(fn ($line) => $line['price'], $lines)
                || $review['amounts'] !== collect($totals)->except('coupon')->all())) {
                throw ValidationException::withMessages(['cart' => 'Prices or delivery charges changed. Review the current total before placing the order.']);
            }
            $method = $input['payment'];
            if (! array_key_exists($method, $this->methods->available()) || ($method === 'payfast' && $totals['total'] > 0 && $totals['total'] < 500)) {
                throw ValidationException::withMessages(['payment' => 'Choose an available payment method. Payfast requires at least R5.00.']);
            }
            $status = $totals['total'] === 0 ? 'payment_confirmed' : 'pending_payment';
            $order = Order::create(array_merge(collect($totals)->except('coupon')->all(), [
                'user_id' => $user, 'coupon_id' => $totals['coupon']?->id, 'name' => $input['name'],
                'email' => $input['email'], 'phone' => $input['phone'], 'checkout_token' => $input['checkout_token'],
                'reference' => 'IT-'.Str::upper(Str::random(12)), 'public_token' => Str::uuid()->toString(),
                'status' => $status, 'delivery' => $delivery, 'billing' => ! empty($input['billing_address']) ? ['address' => $input['billing_address']] : null,
                'shipping_name' => $rate->name, 'shipping_type' => $rate->type, 'currency' => $currency,
                'terms_version' => $termsVersion, 'terms_accepted_at' => $termsVersion !== null ? now() : null,
                'reservation_expires_at' => ($method !== 'cod' && $totals['total'] > 0)
                    ? now()->addHours($method === 'bank' ? 48 : 2) : null,
            ]));
            $order->history()->create(['status' => $status]);
            $order->payment()->create(['gateway' => $totals['total'] === 0 ? 'free' : $method,
                'status' => $totals['total'] === 0 ? 'successful' : 'pending', 'amount' => $order->total,
                'currency' => $currency, 'verified_at' => $totals['total'] === 0 ? now() : null]);

            foreach ($lines as $line) {
                $product = $line['product'];
                $variant = $line['variant'];
                $stock = $variant ?? $product;
                $quantity = $line['quantity'];
                $stock->decrement('stock', $quantity);
                $order->items()->create(['product_id' => $product->id, 'product_variant_id' => $variant?->id,
                    'name' => $product->name.($variant ? ' — '.$variant->name : ''), 'sku' => $stock->sku,
                    'unit_price' => $line['price'], 'quantity' => $quantity]);
                InventoryMovement::create(['product_id' => $product->id, 'product_variant_id' => $variant?->id,
                    'order_id' => $order->id, 'quantity' => -$quantity, 'reason' => 'order_reserved']);
                if ($stock->stock <= $product->low_stock && $stock->stock + $quantity > $product->low_stock) {
                    $this->notifications->owner('Low stock', $stock->sku.' has '.$stock->stock.' available.');
                }
            }

            $this->notifications->order($order, 'Order received', 'Your order has been recorded. Check the order page for payment and delivery updates.');
            $this->notifications->owner('New order '.$order->reference, 'An order is ready for review.', route('owner.orders.edit', $order));

            return $order;
        }, 3);
    }

    public function transition(Order $order, string $status, ?int $actor = null, array $details = []): void
    {
        DB::transaction(function () use ($order, $status, $actor, $details) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $payment = $order->payment()->lockForUpdate()->firstOrFail();
            if (($details['expired'] ?? false) && ($order->status !== 'pending_payment'
                || ! in_array($payment->status, ['pending', 'failed'], true) || ! $order->reservation_expires_at?->isPast())) {
                return;
            }
            if ($status !== $order->status) {
                if (! in_array($status, self::TRANSITIONS[$order->status] ?? [], true)
                    || ($status === 'ready_for_collection' && $order->shipping_type !== 'pickup')
                    || ($status === 'shipped' && $order->shipping_type !== 'delivery')
                    || ($status === 'processing' && $payment->status !== 'successful' && $payment->gateway !== 'cod')
                    || ($status === 'delivered' && $payment->status !== 'successful')) {
                    throw ValidationException::withMessages(['status' => 'That status change is not available for this order. Check payment and delivery first.']);
                }
                if ($status === 'cancelled' && ! $order->stock_released_at) {
                    $this->release($order, $actor);
                }
                $order->update(['status' => $status, 'reservation_expires_at' => null]);
                $order->history()->create(['status' => $status, 'user_id' => $actor]);
                $label = str_replace('_', ' ', $status);
                $this->notifications->order($order, 'Order update', 'Your order is now '.$label.'.');
            }
            $order->update(array_intersect_key($details, array_flip(['tracking', 'owner_note'])));
            if ($actor) {
                AuditLog::create(['action' => 'order.updated', 'subject' => 'order', 'subject_id' => $order->id, 'user_id' => $actor]);
            }
        }, 3);
    }

    private function release(Order $order, ?int $actor): void
    {
        $items = $order->items()->orderBy('product_id')->orderBy('product_variant_id')->get();
        Product::whereIn('id', $items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get();
        foreach ($items as $item) {
            $stock = $item->product_variant_id ? ProductVariant::findOrFail($item->product_variant_id) : Product::findOrFail($item->product_id);
            $stock->increment('stock', $item->quantity);
            InventoryMovement::create(['product_id' => $item->product_id, 'product_variant_id' => $item->product_variant_id,
                'order_id' => $order->id, 'quantity' => $item->quantity, 'reason' => 'reservation_released', 'user_id' => $actor]);
        }
        $order->update(['stock_released_at' => now()]);
    }

    public function markPaid(Order $order, Payment $payment, string $reference): void
    {
        $payment->update(['status' => 'successful', 'gateway_reference' => $reference, 'verified_at' => now()]);
        if ($order->status === 'pending_payment') {
            $order->update(['status' => 'payment_confirmed', 'reservation_expires_at' => null]);
            $order->history()->create(['status' => 'payment_confirmed']);
        }
        $this->notifications->order($order, 'Payment confirmed', $order->status === 'cancelled'
            ? 'Payment arrived after the order was cancelled. The store will contact you to resolve it.'
            : 'Your payment has been received and verified.');
        $this->notifications->owner('Payment confirmed '.$order->reference, $order->status === 'cancelled'
            ? 'Payment arrived on a cancelled order. Review the payment and arrange a refund.' : 'Payment is confirmed.',
            route('owner.orders.edit', $order));
    }
}
