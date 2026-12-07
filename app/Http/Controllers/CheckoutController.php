<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Services\CartService;
use App\Services\Orders;
use App\Services\OrderTotals;
use App\Services\PayfastGateway;
use App\Services\PaymentMethods;
use App\Support\StoreSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController
{
    public function __construct(private CartService $cart, private OrderTotals $totals, private PaymentMethods $methods) {}

    public function cart(Request $request)
    {
        $lines = $this->cart->lines($this->cart->items($request), strict: false);

        return view('shop.cart', ['lines' => $lines, 'totals' => $this->totals->calculate($lines, null, null)]);
    }

    public function add(Request $request, Product $product)
    {
        abort_unless($product->active, 404);
        $input = $request->validate(['quantity' => 'required|integer|min:1|max:50', 'variant' => 'nullable|integer|min:1', 'intent' => 'nullable|in:checkout']);
        $this->cart->update($request, $product->id.':'.($input['variant'] ?? 0), $input['quantity'], add: true);

        return ($input['intent'] ?? null) === 'checkout'
            ? redirect()->route('checkout')
            : back()->with('status', 'Added to your cart.');
    }

    public function update(Request $request, string $key)
    {
        $input = $request->validate(['quantity' => 'required|integer|min:0|max:50']);
        $this->cart->update($request, $key, $input['quantity']);

        return back()->with('status', 'Cart updated.');
    }

    public function show(Request $request)
    {
        $items = $this->cart->items($request);
        if (! $items) {
            return redirect()->route('cart');
        }
        $lines = $this->cart->lines($items, strict: false);
        if (collect($lines)->contains(fn ($line) => ! $line['available'])) {
            return redirect()->route('cart')->withErrors(['cart' => 'Update unavailable items before checking out.']);
        }
        $token = $request->session()->get('checkout_token') ?? Str::uuid()->toString();
        $request->session()->put('checkout_token', $token);
        $rates = ShippingRate::where('active', true)->orderBy('id')->get();
        $addresses = $request->user()?->addresses()->orderBy('id')->get() ?? collect();

        return view('shop.checkout', ['rates' => $rates, 'methods' => $this->methods->available(),
            'addresses' => $addresses, 'totals' => $this->totals->calculate($lines, null, null), 'token' => $token]);
    }

    public function review(Request $request)
    {
        $input = $request->validate([
            'checkout_token' => 'required|uuid', 'name' => 'required|string|max:120', 'email' => 'required|email:rfc|max:254',
            'phone' => ['required', 'regex:/\A[+0-9 ()\-]{7,30}\z/'], 'shipping_rate_id' => 'required|integer',
            'address' => 'nullable|string|max:250', 'town' => 'nullable|string|max:120',
            'province' => ['nullable', Rule::in(config('store.provinces'))], 'postcode' => 'nullable|string|max:15',
            'billing_address' => 'nullable|string|max:250', 'coupon' => 'nullable|string|max:40',
            'payment' => ['required', Rule::in(array_keys($this->methods->available()))],
        ]);
        abort_unless($input['checkout_token'] === $request->session()->get('checkout_token'), 419);
        $rate = ShippingRate::where('active', true)->find($input['shipping_rate_id']);
        if (! $rate || ! $rate->matches($input['province'] ?? null)) {
            return back()->withInput()->withErrors(['shipping_rate_id' => 'Choose a delivery method available for your province.']);
        }
        if ($rate->type === 'delivery') {
            $request->validate(['address' => 'required', 'town' => 'required', 'province' => 'required', 'postcode' => 'required']);
        }
        $items = $this->cart->items($request);
        abort_if(! $items, 409);
        $lines = $this->cart->lines($items);
        $totals = $this->totals->calculate($lines, $rate, $input['coupon'] ?? null);
        if ($input['payment'] === 'payfast' && $totals['total'] > 0 && $totals['total'] < 500) {
            return back()->withInput()->withErrors(['payment' => 'Payfast requires a total of at least R5.00.']);
        }
        $prices = array_map(fn ($line) => $line['price'], $lines);
        $amounts = collect($totals)->except('coupon')->all();
        $reviewToken = Str::uuid()->toString();
        $deliveryMethod = $rate->only(['id', 'name', 'type']);
        $currency = app(StoreSettings::class)->get('currency');
        $terms = Page::checkoutTerms();
        $termsVersion = $terms?->version();
        $request->session()->put('checkout_review', compact('input', 'items', 'prices', 'amounts', 'reviewToken', 'deliveryMethod', 'currency', 'termsVersion'));
        $request->session()->flashInput($input);

        return view('shop.review', ['input' => $input, 'rates' => $rate, 'totals' => $totals, 'lines' => $lines,
            'method' => $this->methods->available()[$input['payment']], 'reviewToken' => $reviewToken, 'terms' => $terms]);
    }

    public function place(Request $request, Orders $orders)
    {
        $confirmation = $request->validate(['checkout_token' => 'required|uuid', 'review_token' => 'required|uuid']);
        $token = $confirmation['checkout_token'];
        $reviewToken = $confirmation['review_token'];
        $prior = $request->session()->get('last_checkout');
        if (($prior['token'] ?? null) === $token && ($prior['reviewToken'] ?? null) === $reviewToken) {
            return redirect()->route('orders.show', $prior['receipt']);
        }
        $review = $request->session()->get('checkout_review');
        if (! $review || $token !== $request->session()->get('checkout_token') || $reviewToken !== ($review['reviewToken'] ?? null)
            || $token !== $review['input']['checkout_token']) {
            return redirect()->route('checkout')->withErrors(['cart' => 'Review the current order before placing it.']);
        }
        if ($review['termsVersion'] !== null && ! $request->boolean('terms_accepted')) {
            return redirect()->route('checkout')->withInput($review['input'])->withErrors(['terms_accepted' => 'Accept the store terms to place your order.']);
        }

        $items = $this->cart->items($request);
        if ($items !== $review['items'] && ! Order::where('checkout_token', $token)->exists()) {
            return redirect()->route('checkout')->withErrors(['cart' => 'Your cart changed. Review the current items before placing the order.']);
        }
        try {
            $order = $orders->place($review['input'], $review['items'], $request->user()?->id, $review);
        } catch (ValidationException $exception) {
            return redirect()->route('checkout')->withInput($review['input'])->withErrors($exception->errors());
        }
        $this->cart->consume($request, $review['items']);
        $request->session()->forget(['checkout_token', 'checkout_review']);
        $request->session()->put('last_checkout', ['token' => $token, 'reviewToken' => $reviewToken, 'receipt' => $order->public_token]);

        return $order->payment->gateway === 'payfast'
            ? redirect()->route('orders.pay', $order->public_token)
            : redirect()->route('orders.show', $order->public_token);
    }

    public function receipt(string $token)
    {
        $order = Order::where('public_token', $token)->with(['items', 'payment', 'history'])->firstOrFail();

        return view('shop.order', compact('order'));
    }

    public function pay(string $token, PayfastGateway $gateway)
    {
        $order = Order::where('public_token', $token)->with('payment')->firstOrFail();
        abort_unless($gateway->enabled() && $order->payment->gateway === 'payfast', 404);
        if ($order->status !== 'pending_payment' || ! in_array($order->payment->status, ['pending', 'failed'], true)
            || ! $order->reservation_expires_at?->isFuture()) {
            return redirect()->route('orders.show', $token);
        }

        return view('shop.pay', ['order' => $order, ...$gateway->form($order)]);
    }

    public function invoice(string $token)
    {
        $order = Order::where('public_token', $token)->with(['items', 'payment'])->firstOrFail();
        $response = response()->view('shop.invoice', compact('order'));
        if (request()->boolean('download')) {
            $response->header('Content-Disposition', 'attachment; filename="'.$order->reference.'.html"');
        }

        return $response;
    }
}
