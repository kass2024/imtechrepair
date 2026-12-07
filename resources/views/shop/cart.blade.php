@extends('layouts.store')
@section('title','Shopping cart')
@section('content')
<div class="wrap page-content">
<header class="page-head"><div class="crumbs"><a href="{{ route('shop') }}">Shop</a> / Cart</div><h1>Shopping cart</h1></header>
@if(!$lines)<x-empty icon="shopping-cart" title="Your cart is empty"><a class="btn btn-primary" href="{{ route('shop') }}">Browse products</a></x-empty>
@else
<div class="layout-side"><div class="panel stack">
@foreach($lines as $key=>$line)
    <div class="border-b border-border pb-4 last:border-b-0 last:pb-0 stack">
        <div class="actions justify-between">
            <div><h3>@if($line['product']?->active)<a href="{{ route('products.show',$line['product']) }}">{{ $line['product']->name }}</a>@else{{ $line['product']?->name ?? 'Unavailable product' }}@endif</h3>
                @if($line['variant'])<p class="muted">{{ $line['variant']->name }}</p>@endif
                @if(!$line['available'])<span class="tag tag-warn">Quantity unavailable</span>@endif
            </div><strong>{{ \App\Support\Money::display($line['price'] * $line['quantity']) }}</strong>
        </div>
        <div class="actions">
            <form method="post" action="{{ route('cart.update',$key) }}" class="actions items-end">@csrf @method('PATCH')
                <div class="w-24"><x-field label="Quantity" name="quantity" type="number" min="1" max="50" required :value="$line['quantity']" /></div>
                <button class="btn btn-outline">Update</button>
            </form>
            <form method="post" action="{{ route('cart.update',$key) }}" class="self-end">@csrf @method('PATCH')<input type="hidden" name="quantity" value="0"><button class="btn btn-outline">Remove</button></form>
        </div>
    </div>
@endforeach
</div><aside class="panel stack"><h2>Order summary</h2><x-totals :amounts="$totals" :estimate="true" />
@if(collect($lines)->every('available'))<a class="btn btn-primary" href="{{ route('checkout') }}">Go to checkout</a>@else<p class="muted">Update unavailable items to continue.</p>@endif
<a class="text-link" href="{{ route('shop') }}">Continue shopping</a></aside></div>
@endif
</div>
@endsection
