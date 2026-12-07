@extends('layouts.store')
@section('title','Wishlist')
@section('content')
<div class="wrap page-content stack"><header class="page-head"><h1>Wishlist</h1></header>
@forelse($products as $product)
    @if($loop->first)<div class="product-grid">@endif
    <div class="stack"><x-product-card :product="$product" /><form method="post" action="{{ route('wishlist.toggle',$product) }}">@csrf<button class="btn btn-outline btn-small">Remove {{ $product->name }}</button></form></div>
    @if($loop->last)</div>@endif
@empty<x-empty icon="heart" title="Your wishlist is empty"><a class="text-link" href="{{ route('shop') }}">Browse products</a></x-empty>@endforelse
{{ $products->links() }}
</div>
@endsection
