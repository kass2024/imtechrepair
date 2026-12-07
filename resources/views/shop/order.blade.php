@extends('layouts.store')
@inject('store', 'App\Support\StoreSettings')
@section('title','Order '.$order->reference)
@section('content')
<div class="wrap page-content"><header class="page-head"><span class="eyebrow">Order {{ $order->reference }}</span><h1>Order details</h1></header>
<div class="layout-side"><div class="stack">
<section class="panel stack"><h2>Items</h2><dl class="dl-rows">@foreach($order->items as $item)<div><dt>{{ $item->quantity }} × {{ $item->name }}</dt><dd>{{ \App\Support\Money::display($item->unit_price * $item->quantity,$order->currency) }}</dd></div>@endforeach</dl>
<div class="actions"><a class="btn btn-outline" href="{{ route('orders.invoice',$order->public_token) }}">Printable invoice</a><a class="btn btn-outline" href="{{ route('orders.invoice',[$order->public_token,'download'=>1]) }}">Download invoice</a></div></section>
<section class="panel stack"><h2>Tracking</h2>@if($order->tracking)<p>Tracking reference <strong>{{ $order->tracking }}</strong></p>@endif
<dl class="dl-rows">@foreach($order->history as $entry)<div><dt><x-status :value="$entry->status" /></dt><dd>{{ $entry->created_at->timezone(config('store.timezone'))->format('j M Y, H:i') }}</dd></div>@endforeach</dl></section>
@if($order->status === 'delivered')
<form class="panel stack" method="post" action="{{ route('orders.return',$order->public_token) }}">@csrf<h2>Request a return</h2><x-field label="Reason for return" name="reason" type="textarea" required maxlength="1000" /><div><button class="btn btn-outline">Submit request</button></div></form>
@endif
</div><aside class="panel stack"><h2>Order summary</h2><div class="actions"><x-status :value="$order->status" /><span class="muted">Payment</span><x-status :value="$order->payment->status" /></div>
<x-totals :amounts="$order->only(['subtotal','discount','shipping','tax','total'])" :currency="$order->currency" /><p>{{ $order->shipping_name }}</p>
@if($order->status === 'pending_payment')
    @if($order->payment->gateway === 'payfast' && $order->reservation_expires_at?->isFuture() && app(\App\Services\PayfastGateway::class)->enabled())
        <a class="btn btn-primary" href="{{ route('orders.pay',$order->public_token) }}">Continue to Payfast</a>
    @elseif($order->payment->gateway === 'bank')<p class="whitespace-pre-line">{{ $store->get('bank_instructions') }}</p><p>Use {{ $order->reference }} as your transfer reference.</p>
    @elseif($order->payment->gateway === 'cod')<p>Payment is due on delivery or collection.</p>@endif
@endif
</aside></div></div>
@endsection
