@extends('layouts.owner')
@section('title','Dashboard')
@section('subtitle','Track store activity and handle orders, stock and repair requests.')
@section('primary')
    @can('products')
        <a class="btn btn-primary" href="{{ route('owner.products.create') }}"><x-icon name="plus" /> Add product</a>
    @endcan
@endsection

@section('content')
<div class="dashboard">
    <section class="metrics overview-metrics" aria-label="Store summary">
        @foreach([
            'Products' => ['package', 'In your catalog'],
            'Orders' => ['shopping-bag', 'In the report period'],
            'Gross sales' => ['credit-card', 'In the report period'],
            'Open bookings' => ['calendar-days', 'Currently in progress or awaiting action'],
        ] as $label => [$icon, $context])
            <div class="panel metric">
                <span class="metric-icon"><x-icon :name="$icon" /></span>
                <span class="metric-label">{{ $label }}</span>
                <strong>{{ $metrics[$label] }}</strong>
                <small class="muted">{{ $context }}</small>
            </div>
        @endforeach
    </section>

    <section class="panel dashboard-panel">
        <h2 class="dashboard-heading">Needs attention</h2>
        <ul class="attention-grid">
            @foreach([
                'Awaiting payment' => ['orders', 'owner.orders', 'credit-card', ['status' => 'pending_payment']],
                'Unread enquiries' => ['messages', 'owner.messages', 'inbox', []],
                'Low-stock SKUs' => ['inventory', 'owner.inventory', 'boxes', []],
                'Out-of-stock SKUs' => ['inventory', 'owner.inventory', 'package', []],
            ] as $label => [$permission, $destination, $icon, $parameters])
                <li>
                    @can($permission)
                        <a class="attention-item" href="{{ route($destination, $parameters) }}">
                            <x-icon :name="$icon" /><span>{{ $label }}</span><strong>{{ $metrics[$label] }}</strong>
                        </a>
                    @else
                        <div class="attention-item">
                            <x-icon :name="$icon" /><span>{{ $label }}</span><strong>{{ $metrics[$label] }}</strong>
                        </div>
                    @endcan
                </li>
            @endforeach
        </ul>
    </section>

    <div class="two">
        <section class="panel dashboard-panel">
            <div class="actions justify-between">
                <h2 class="dashboard-heading">Recent orders</h2>
                @can('orders')<a class="text-link" href="{{ route('owner.orders') }}">All orders</a>@endcan
            </div>
            @forelse($recentOrders as $order)
                <div class="dashboard-row actions justify-between">
                    @can('orders')
                        <a class="text-link" href="{{ route('owner.orders.edit', $order) }}">{{ $order->reference }}</a>
                    @else
                        <span>{{ $order->reference }}</span>
                    @endcan
                    <x-status :value="$order->status" />
                    <strong>{{ \App\Support\Money::display($order->total, $order->currency) }}</strong>
                </div>
            @empty
                <p class="dashboard-empty"><x-icon name="shopping-bag" /> No orders in this report period.</p>
            @endforelse
        </section>
        <section class="panel dashboard-panel">
            <div class="actions justify-between">
                <h2 class="dashboard-heading">Recent bookings</h2>
                @can('bookings')<a class="text-link" href="{{ route('owner.bookings') }}">All bookings</a>@endcan
            </div>
            @forelse($recentBookings as $booking)
                <div class="dashboard-row actions justify-between">
                    @can('bookings')
                        <a class="text-link" href="{{ route('owner.bookings.edit', $booking) }}">{{ $booking->service->name }}</a>
                    @else
                        <span>{{ $booking->service->name }}</span>
                    @endcan
                    <x-status :value="$booking->status" />
                </div>
            @empty
                <p class="dashboard-empty"><x-icon name="calendar-days" /> No support bookings yet.</p>
            @endforelse
        </section>
    </div>

    <section class="panel dashboard-panel">
        <h2 class="dashboard-heading">Sales report</h2>
        <form class="report-filters" method="get" action="{{ route('owner.dashboard') }}">
            <x-field label="From" name="from" type="date" :value="request('from',now(config('store.timezone'))->subDays(29)->toDateString())" />
            <x-field label="To" name="to" type="date" :value="request('to',now(config('store.timezone'))->toDateString())" />
            <button class="btn btn-primary">Update report</button>
            @can('reports')
                <a class="btn btn-outline report-export" href="{{ route('owner.reports.export', request()->only('from','to')) }}"><x-icon name="download" /> Export orders CSV</a>
            @endcan
        </form>
    </section>

    <div class="two">
        <section class="panel dashboard-panel">
            <h2 class="dashboard-heading">Sales trend</h2>
            @forelse($trends as $day => $total)
                <div class="mini-row"><span>{{ $day }}</span><progress value="{{ $total }}" max="{{ max(1, $trends->max()) }}" aria-label="Sales on {{ $day }}"></progress><strong>{{ \App\Support\Money::display((int) $total) }}</strong></div>
            @empty
                <p class="dashboard-empty">No verified sales in this report period.</p>
            @endforelse
            <dl class="dl-rows">
                @foreach(['Net sales after refunds', 'Refunds', 'Completed orders', 'Customer accounts'] as $label)
                    <div><dt>{{ $label }}</dt><dd>{{ $metrics[$label] }}</dd></div>
                @endforeach
            </dl>
        </section>
        <section class="panel dashboard-panel">
            <h2 class="dashboard-heading">Payment methods</h2>
            @if($gateways->isNotEmpty())
                <dl class="dl-rows">
                    @foreach($gateways as $gateway => $amount)
                        <div><dt>{{ strtoupper($gateway) }}</dt><dd>{{ \App\Support\Money::display((int) $amount) }}</dd></div>
                    @endforeach
                </dl>
            @else
                <p class="dashboard-empty">No payments in this report period.</p>
            @endif
            <h2 class="dashboard-heading">Order statuses</h2>
            @if($statuses->isNotEmpty())
                <dl class="dl-rows">
                    @foreach($statuses as $status => $count)
                        <div><dt><x-status :value="$status" /></dt><dd>{{ $count }}</dd></div>
                    @endforeach
                </dl>
            @else
                <p class="dashboard-empty">No orders in this report period.</p>
            @endif
        </section>
        <section class="panel dashboard-panel">
            <h2 class="dashboard-heading">Best-selling products</h2>
            @if($bestsellers->isNotEmpty())
                <dl class="dl-rows">
                    @foreach($bestsellers as $name => $units)
                        <div><dt>{{ $name }}</dt><dd>{{ $units }} sold</dd></div>
                    @endforeach
                </dl>
            @else
                <p class="dashboard-empty">No verified product sales in this report period.</p>
            @endif
        </section>
        <section class="panel dashboard-panel">
            <h2 class="dashboard-heading">Recent transactions</h2>
            @if($recentPayments->isNotEmpty())
                <dl class="dl-rows">
                    @foreach($recentPayments as $payment)
                        <div><dt>{{ $payment->order->reference }} · {{ strtoupper($payment->gateway) }}</dt><dd>{{ \App\Support\Money::display($payment->amount, $payment->currency) }}</dd></div>
                    @endforeach
                </dl>
            @else
                <p class="dashboard-empty">No verified transactions in this report period.</p>
            @endif
        </section>
    </div>
</div>
@endsection
