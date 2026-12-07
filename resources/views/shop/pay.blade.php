@extends('layouts.store')
@section('title','Pay for your order')
@section('content')
<div class="wrap auth-screen"><section class="panel narrow stack">
<h1 class="text-3xl">Pay with Payfast</h1>
<p>Order {{ $order->reference }} · <strong>{{ \App\Support\Money::display($order->total,$order->currency) }}</strong></p>
<p class="muted">Continue to Payfast to choose a payment option. You can check the verified payment status from your order page.</p>
<form method="post" action="{{ $action }}">@foreach($fields as $name=>$value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach<button class="btn btn-primary">Continue to Payfast</button></form>
<a class="text-link" href="{{ route('orders.show',$order->public_token) }}">Back to order</a>
</section></div>
@endsection
