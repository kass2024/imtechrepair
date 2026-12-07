@extends('layouts.owner')
@section('title','Order '.$order->reference)
@section('content')
@php($payment = $order->payment)
<div class="stack-lg">
<div class="actions"><a class="text-link" href="{{ route('owner.orders') }}">Back to orders</a><a class="btn btn-outline btn-small" href="{{ route('orders.invoice',$order->public_token) }}">Open invoice</a></div>
<div class="two">
<section class="panel stack"><h2>Customer & items</h2><p><strong>{{ $order->name }}</strong><br>{{ $order->email }} · {{ $order->phone }}</p>
<p>{{ $order->shipping_name }} @if($order->delivery)<br>{{ implode(', ',$order->delivery) }}@endif</p>
<dl class="dl-rows">@foreach($order->items as $item)<div><dt>{{ $item->quantity }} × {{ $item->name }}<br><small>{{ $item->sku }}</small></dt><dd>{{ \App\Support\Money::display($item->quantity*$item->unit_price,$order->currency) }}</dd></div>@endforeach</dl>
<x-totals :amounts="$order->only(['subtotal','discount','shipping','tax','total'])" :currency="$order->currency" /></section>
<section class="panel stack"><h2>Fulfilment</h2>
<form class="stack" method="post" action="{{ route('owner.orders.update',$order) }}">@csrf @method('PATCH')
<label class="field">Order status<select name="status">@foreach([$order->status,...(\App\Services\Orders::TRANSITIONS[$order->status] ?? [])] as $status)
<option value="{{ $status }}" @selected(old('status',$order->status) === $status)>{{ ucfirst(str_replace('_',' ',$status)) }}</option>@endforeach</select></label>
<x-field label="Tracking reference" name="tracking" :value="$order->tracking" />
<x-field label="Private note" name="owner_note" type="textarea" :value="$order->owner_note" />
<div><button class="btn btn-primary">Save order</button></div></form>
<h3>Status history</h3><dl class="dl-rows">@foreach($order->history as $entry)<div><dt><x-status :value="$entry->status" /></dt><dd>{{ $entry->created_at->timezone(config('store.timezone'))->format('j M Y H:i') }}</dd></div>@endforeach</dl>
</section>
<section class="panel stack"><h2>Payment & refunds</h2>
<div class="actions"><strong>{{ strtoupper($payment->gateway) }}</strong><x-status :value="$payment->status" /></div>
@if($payment->gateway_reference)<p>Transaction {{ $payment->gateway_reference }}</p>@endif
@if($payment->verified_at)<p>Verified {{ $payment->verified_at->timezone(config('store.timezone'))->format('j M Y H:i') }}</p>@endif
@foreach($payment->events as $event)<p class="muted">{{ $event->status }} {{ $event->gateway_reference }} notification received {{ $event->created_at->timezone(config('store.timezone'))->format('j M Y H:i') }}</p>@endforeach
@can('payments')
    @if($payment->status === 'pending' && in_array($payment->gateway,['cod','bank'],true))
    <form class="stack" method="post" action="{{ route('owner.orders.payment',$order) }}" data-confirm="Confirm you have received this payment?">@csrf<x-field label="Receipt or bank reference" name="reference" required /><button class="btn btn-primary">Record payment received</button></form>
    @endif
    @if($payment->status === 'successful' && $payment->amount > 0)
    <form class="stack border-t border-border pt-3" method="post" action="{{ route('owner.orders.refund',$order) }}" data-confirm="Record this completed refund?">@csrf
        <p class="muted">After sending the refund through your payment provider or bank, record the reference here.</p>
        <div class="two"><x-field label="Refund amount" name="amount" type="number" min=".01" step=".01" required /><x-field label="Refund reference" name="reference" required /></div>
        <x-field label="Refund reason" name="reason" required /><div><button class="btn btn-outline">Record refund</button></div>
    </form>
    @endif
@endcan
@foreach($payment->refunds as $refund)<div>{{ \App\Support\Money::display($refund->amount,$order->currency) }} · {{ $refund->reference }}<p class="muted">{{ $refund->reason }}</p></div>@endforeach
</section>
<section class="panel stack"><h2>Returns</h2>
@forelse($order->returns as $return)
<form class="stack border-b border-border pb-3" method="post" action="{{ route('owner.orders.returns',[$order,$return]) }}">@csrf @method('PATCH')
<p>{{ $return->reason }}</p><label class="field">Request status<select name="status">@foreach(['requested','approved','declined','received'] as $status)<option value="{{ $status }}" @selected($status === $return->status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
<x-field label="Private note" name="owner_note" :value="$return->owner_note" /><div><button class="btn btn-outline">Save return</button></div></form>
@empty<p class="muted">No return requests.</p>@endforelse</section>
</div></div>
@endsection
