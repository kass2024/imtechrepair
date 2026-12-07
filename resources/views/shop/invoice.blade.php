@extends('layouts.store')
@inject('store', 'App\Support\StoreSettings')
@section('title','Invoice '.$order->reference)
@section('content')
<div class="wrap page-content"><header class="page-head"><h1>Order invoice</h1></header>
<section class="panel stack">
<h2>{{ $store->get('name') }}</h2><p>{{ $order->reference }} · {{ $order->created_at->timezone(config('store.timezone'))->format('j F Y') }}</p>
<p>Customer {{ $order->name }} · {{ $order->email }}</p>
@if($order->delivery)<p>Delivery {{ implode(', ', $order->delivery) }}</p>@endif
@if($order->billing)<p>Billing {{ implode(', ', $order->billing) }}</p>@endif
<div class="table-wrap"><table><thead><tr><th>Item</th><th>SKU</th><th>Qty</th><th>Unit price</th></tr></thead><tbody>
@foreach($order->items as $item)<tr><td>{{ $item->name }}</td><td>{{ $item->sku }}</td><td>{{ $item->quantity }}</td><td>{{ \App\Support\Money::display($item->unit_price,$order->currency) }}</td></tr>@endforeach
</tbody></table></div>
<x-totals :amounts="$order->only(['subtotal','discount','shipping','tax','total'])" :currency="$order->currency" />
<div class="actions"><span>Payment</span><x-status :value="$order->payment->status" /></div>
<div class="actions no-print"><button class="btn btn-outline" type="button" data-print>Print invoice</button><a class="text-link" href="{{ route('orders.show',$order->public_token) }}">Back to order</a></div>
</section></div>
@endsection
