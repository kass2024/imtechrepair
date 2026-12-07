@extends('layouts.owner')
@section('title','Dashboard')
@section('content')
<div class="stack-lg">
    <form class="panel actions items-end" method="get" action="{{ route('owner.dashboard') }}">
        <x-field label="From" name="from" type="date" :value="request('from',now(config('store.timezone'))->subDays(29)->toDateString())" />
        <x-field label="To" name="to" type="date" :value="request('to',now(config('store.timezone'))->toDateString())" />
        <button class="btn btn-primary">Update report</button>
        @can('reports')<a class="btn btn-outline" href="{{ route('owner.reports.export',request()->only('from','to')) }}">Export orders CSV</a>@endcan
    </form>
    <section class="metrics" aria-label="Store metrics">@foreach($metrics as $label=>$value)<div class="panel metric"><span>{{ $label }}</span><strong>{{ $value }}</strong></div>@endforeach</section>
    <div class="two">
        <section class="panel stack"><h2>Sales trend</h2>
        @forelse($trends as $day=>$total)<div class="mini-row"><span>{{ $day }}</span><progress value="{{ $total }}" max="{{ max(1,$trends->max()) }}" aria-label="Sales on {{ $day }}"></progress><strong>{{ \App\Support\Money::display((int)$total) }}</strong></div>
        @empty<p class="muted">No verified sales in this date range.</p>@endforelse
        </section>
        <section class="panel stack"><h2>Payment methods</h2><dl class="dl-rows">
            @forelse($gateways as $gateway=>$amount)<div><dt>{{ strtoupper($gateway) }}</dt><dd>{{ \App\Support\Money::display((int)$amount) }}</dd></div>@empty<p class="muted">No payments in this date range.</p>@endforelse
        </dl><h2>Order statuses</h2><dl class="dl-rows">@forelse($statuses as $status=>$count)<div><dt><x-status :value="$status" /></dt><dd>{{ $count }}</dd></div>@empty<p class="muted">No orders in this date range.</p>@endforelse</dl></section>
        <section class="panel stack"><h2>Recent orders</h2>
            @forelse($recentOrders as $order)<div class="actions justify-between">@can('orders')<a class="text-link" href="{{ route('owner.orders.edit',$order) }}">{{ $order->reference }}</a>@else<span>{{ $order->reference }}</span>@endcan<x-status :value="$order->status" /><strong>{{ \App\Support\Money::display($order->total,$order->currency) }}</strong></div>
            @empty<p class="muted">No orders in this date range.</p>@endforelse
        </section>
        <section class="panel stack"><h2>Recent bookings</h2>
            @forelse($recentBookings as $booking)<div class="actions justify-between">@can('bookings')<a class="text-link" href="{{ route('owner.bookings.edit',$booking) }}">{{ $booking->service->name }}</a>@else<span>{{ $booking->service->name }}</span>@endcan<x-status :value="$booking->status" /></div>
            @empty<p class="muted">No bookings yet.</p>@endforelse
        </section>
        <section class="panel stack"><h2>Best-selling products</h2><dl class="dl-rows">@forelse($bestsellers as $name=>$units)<div><dt>{{ $name }}</dt><dd>{{ $units }} sold</dd></div>@empty<p class="muted">No verified product sales yet.</p>@endforelse</dl></section>
        <section class="panel stack"><h2>Recent transactions</h2><dl class="dl-rows">@forelse($recentPayments as $payment)<div><dt>{{ $payment->order->reference }} · {{ strtoupper($payment->gateway) }}</dt><dd>{{ \App\Support\Money::display($payment->amount,$payment->currency) }}</dd></div>@empty<p class="muted">No verified transactions in this date range.</p>@endforelse</dl></section>
    </div>
</div>
@endsection
