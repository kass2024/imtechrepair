@extends('layouts.store')
@section('title','Review your order')
@section('content')
<div class="wrap page-content">
<header class="page-head"><div class="crumbs"><a href="{{ route('cart') }}">Cart</a> / <a href="{{ route('checkout') }}">Checkout</a> / Review</div><h1>Review your order</h1></header>
<div class="layout-side"><section class="panel stack"><h2>Items & fulfilment</h2><dl class="dl-rows">
@foreach($lines as $line)<div><dt>{{ $line['quantity'] }} × {{ $line['product']->name }}{{ $line['variant'] ? ' · '.$line['variant']->name : '' }}</dt><dd>{{ \App\Support\Money::display($line['quantity']*$line['price']) }}</dd></div>@endforeach
</dl><p><strong>{{ $input['name'] }}</strong> · {{ $input['email'] }} · {{ $input['phone'] }}</p>
<p><strong>{{ $rates->name }}</strong>@if($rates->type === 'delivery')<br>{{ $input['address'] }}, {{ $input['town'] }}, {{ $input['province'] }} {{ $input['postcode'] }}@endif</p>
<p>{{ $method }}@if($input['coupon'] ?? false) · Discount code {{ $input['coupon'] }}@endif</p>
</section><aside class="panel stack"><h2>Payment summary</h2><x-totals :amounts="$totals" />
<form method="post" action="{{ route('checkout.place') }}" class="stack">@csrf
    <input type="hidden" name="checkout_token" value="{{ $input['checkout_token'] }}">
    <input type="hidden" name="review_token" value="{{ $reviewToken }}">
    @if($terms)
        <label class="check"><input type="checkbox" name="terms_accepted" value="1" required><span>I agree to the <a class="text-link" href="{{ route('page', $terms->slug) }}" target="_blank" rel="noopener">store terms and conditions</a>.</span></label>
    @endif
    <button class="btn btn-primary">Place order</button><a class="text-link text-center" href="{{ route('checkout') }}">Edit checkout details</a>
</form></aside></div></div>
@endsection
