@extends('layouts.owner')
@section('title','Orders')
@section('content')
<section class="panel stack"><form class="actions items-end" method="get"><label class="field">Order status<select name="status"><option value="">All statuses</option>
@foreach(array_keys(\App\Services\Orders::TRANSITIONS) as $value)<option value="{{ $value }}" @selected($value === $status)>{{ ucfirst(str_replace('_',' ',$value)) }}</option>@endforeach
</select></label><button class="btn btn-outline">Filter</button></form>
<div class="table-wrap"><table><thead><tr><th>Reference</th><th>Customer</th><th>Payment</th><th>Fulfilment</th><th>Total</th></tr></thead><tbody>
@forelse($orders as $order)<tr><td><a class="text-link" href="{{ route('owner.orders.edit',$order) }}">{{ $order->reference }}</a><p class="muted">{{ $order->created_at->timezone(config('store.timezone'))->format('j M Y') }}</p></td><td>{{ $order->name }}</td><td><x-status :value="$order->payment->status" /></td><td><x-status :value="$order->status" /></td><td>{{ \App\Support\Money::display($order->total,$order->currency) }}</td></tr>
@empty<tr><td colspan="5">No orders match this view.</td></tr>@endforelse
</tbody></table></div>{{ $orders->links() }}</section>
@endsection
