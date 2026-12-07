@extends('layouts.owner')
@section('title','Dashboard')
@section('subtitle','Monitor your products, orders and service requests.')
@section('primary')
@can('products')
<a class="btn btn-primary" href="{{ route('owner.products.create') }}"><x-icon name="plus" /> Add product</a>
@endcan
@endsection
@section('content')
<div class="stack-lg">
    <section class="metrics overview-metrics" aria-label="Store summary">
        @foreach(['Products'=>'package','Orders'=>'shopping-bag','Gross sales'=>'credit-card','Open bookings'=>'calendar-days'] as $label => $icon)
            <div class="panel metric"><span class="metric-icon"><x-icon :name="$icon" /></span><span>{{ $label }}</span><strong>{{ $metrics[$label] }}</strong></div>
        @endforeach
    </section>
    <section class="panel stack">
        <div class="actions justify-between"><h2 class="dashboard-heading">Needs attention</h2>
            @can('products')<a class="text-link" href="{{ route('owner.products') }}">Manage products</a>@endcan
        </div>
        <div class="attention-grid">
            @foreach(['Awaiting payment'=>['orders','owner.orders','shopping-bag','pending_payment'],'Unread enquiries'=>['messages','owner.messages','inbox',null],'Low-stock SKUs'=>['inventory','owner.inventory','boxes',null],'Out-of-stock SKUs'=>['inventory','owner.inventory','package',null]] as $label => [$permission,$destination,$icon,$status])
                @can($permission)
                    <a class="attention-item" href="{{ route($destination,$status ? ['status'=>$status] : []) }}"><x-icon :name="$icon" /><span>{{ $label }}</span><strong>{{ $metrics[$label] }}</strong></a>
                @else
                    <div class="attention-item"><x-icon :name="$icon" /><span>{{ $label }}</span><strong>{{ $metrics[$label] }}</strong></div>
                @endcan
            @endforeach
        </div>
    </section>
    <form class="panel actions items-end" method="get" action="{{ route('owner.dashboard') }}">
        <x-field label="From" name="from" type="date" :value="request('from',now(config('store.timezone'))->subDays(29)->toDateString())" />
        <x-field label="To" name="to" type="date" :value="request('to',now(config('store.timezone'))->toDateString())" />
        <button class="btn btn-outline">Update report</button>
        @can('reports')<a class="btn btn-outline" href="{{ route('owner.reports.export',request()->only('from','to')) }}"><x-icon name="download" /> Export orders CSV</a>@endcan
    </form>
    <div class="two">
        <section class="panel stack"><h2>Recent orders</h2>
            @forelse($recentOrders as $order)<div class="actions justify-between">@can('orders')<a class="text-link" href="{{ route('owner.orders.edit',$order) }}">{{ $order->reference }}</a>@else<span>{{ $order->reference }}</span>@endcan<x-status :value="$order->status" /><strong>{{ \App\Support\Money::display($order->total,$order->currency) }}</strong></div>
            @empty<p class="muted">Orders from this period will appear here.</p>@endforelse
        </section>
        <section class="panel stack"><h2>Recent bookings</h2>
            @forelse($recentBookings as $booking)<div class="actions justify-between">@can('bookings')<a class="text-link" href="{{ route('owner.bookings.edit',$booking) }}">{{ $booking->service->name }}</a>@else<span>{{ $booking->service->name }}</span>@endcan<x-status :value="$booking->status" /></div>
            @empty<p class="muted">New support bookings will appear here.</p>@endforelse
        </section>
        <section class="panel stack"><h2>Sales trend</h2>
            @forelse($trends as $day=>$total)<div class="mini-row"><span>{{ $day }}</span><progress value="{{ $total }}" max="{{ max(1,$trends->max()) }}" aria-label="Sales on {{ $day }}"></progress><strong>{{ \App\Support\Money::display((int)$total) }}</strong></div>
            @empty<p class="muted">No verified sales in this date range.</p>@endforelse
            <dl class="dl-rows">@foreach(['Net sales after refunds','Refunds','Completed orders','Customer accounts'] as $label)<div><dt>{{ $label }}</dt><dd>{{ $metrics[$label] }}</dd></div>@endforeach</dl>
        </section>
        <section class="panel stack"><h2>Payment methods</h2><dl class="dl-rows">
            @forelse($gateways as $gateway=>$amount)<div><dt>{{ strtoupper($gateway) }}</dt><dd>{{ \App\Support\Money::display((int)$amount) }}</dd></div>@empty<p class="muted">No payments in this date range.</p>@endforelse
        </dl><h2>Order statuses</h2><dl class="dl-rows">@forelse($statuses as $status=>$count)<div><dt><x-status :value="$status" /></dt><dd>{{ $count }}</dd></div>@empty<p class="muted">No orders in this date range.</p>@endforelse</dl></section>
        <section class="panel stack"><h2>Best-selling products</h2><dl class="dl-rows">@forelse($bestsellers as $name=>$units)<div><dt>{{ $name }}</dt><dd>{{ $units }} sold</dd></div>@empty<p class="muted">No verified product sales yet.</p>@endforelse</dl></section>
        <section class="panel stack"><h2>Recent transactions</h2><dl class="dl-rows">@forelse($recentPayments as $payment)<div><dt>{{ $payment->order->reference }} · {{ strtoupper($payment->gateway) }}</dt><dd>{{ \App\Support\Money::display($payment->amount,$payment->currency) }}</dd></div>@empty<p class="muted">No verified transactions in this date range.</p>@endforelse</dl></section>
    </div>
</div>
@endsection
