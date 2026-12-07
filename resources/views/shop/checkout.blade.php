@extends('layouts.store')
@section('title','Checkout')
@section('content')
<div class="wrap page-content">
<header class="page-head"><div class="crumbs"><a href="{{ route('cart') }}">Cart</a> / Checkout</div><h1>Checkout</h1></header>
@if($rates->isEmpty() || !$methods)
<x-empty icon="truck" title="Checkout is temporarily unavailable"><p class="muted">Please contact us to discuss your order.</p><a class="text-link" href="{{ route('contact') }}">Contact the store</a></x-empty>
@else<div class="layout-side"><form class="panel stack" action="{{ route('checkout.review') }}" method="post">
@csrf<input type="hidden" name="checkout_token" value="{{ $token }}">
<h2>Contact details</h2>
<x-field label="Full name" name="name" required autocomplete="name" :value="auth()->user()?->name" />
<div class="two"><x-field label="Email address" name="email" type="email" required autocomplete="email" :value="auth()->user()?->email" />
<x-field label="Phone number" name="phone" type="tel" required autocomplete="tel" :value="auth()->user()?->phone" /></div>
<h2>Delivery or collection</h2>
<label class="field">Fulfilment method<select name="shipping_rate_id" required><option value="">Choose a method</option>
@foreach($rates as $rate)<option value="{{ $rate->id }}" @selected(old('shipping_rate_id') == $rate->id)>{{ $rate->name }}{{ $rate->type === 'delivery' && $rate->price ? ' · from '.\App\Support\Money::display($rate->price) : '' }}</option>@endforeach
</select></label>
<p class="muted">Enter an address for delivery. Collection orders can leave the address blank.</p>
@if($addresses->isNotEmpty())<label class="field">Use a saved address<select data-saved-address><option value="">Choose a saved address</option>@foreach($addresses as $a)
<option value="{{ json_encode($a->only(['address','town','province','postcode'])) }}">{{ $a->label }}</option>@endforeach</select></label>@endif
<x-field label="Street address" name="address" autocomplete="shipping street-address" />
<div class="two"><x-field label="Town or city" name="town" autocomplete="shipping address-level2" />
<label class="field">Province<select name="province" autocomplete="shipping address-level1"><option value="">Choose a province</option>@foreach(config('store.provinces') as $province)<option @selected(old('province') === $province)>{{ $province }}</option>@endforeach</select></label></div>
<x-field label="Postal code" name="postcode" autocomplete="shipping postal-code" />
<x-field label="Billing address, if different" name="billing_address" autocomplete="billing street-address" />
<h2>Payment</h2>
<label class="field">Payment method<select name="payment" required><option value="">Choose a method</option>@foreach($methods as $key=>$name)
<option value="{{ $key }}" @selected(old('payment') === $key)>{{ $name }}</option>@endforeach</select></label>
<x-field label="Discount code, if applicable" name="coupon" maxlength="40" />
<div><button class="btn btn-primary">Review order</button></div>
</form><aside class="panel stack"><h2>Order estimate</h2><x-totals :amounts="$totals" :estimate="true" /><p class="muted">You'll see the final total before placing your order.</p></aside></div>@endif
</div>
@endsection
