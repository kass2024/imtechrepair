@props(['product'])
@inject('store', 'App\Support\StoreSettings')
<article class="product-card">
    <a class="product-cover" href="{{ route('products.show', $product) }}" aria-label="{{ $product->sale_price !== null ? 'Sale · ' : '' }}View {{ $product->name }}">
        @if($product->sale_price !== null)<span class="sale-mark" aria-hidden="true">Sale</span>@endif
        <img loading="lazy" decoding="async" src="{{ asset($product->storefront_picture) }}" alt="{{ $product->images->first()?->alt ?? ($product->picture ? $product->name : 'Category illustration') }}">
    </a>
    <div class="product-body">
        <span class="eyebrow">{{ $product->category->name }}</span>
        <h3><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h3>
        @if($product->rating)<small>{{ number_format($product->rating,1) }} / 5 rating</small>@endif
        <div class="product-bottom">
            @if($product->price === null)
                <span class="enquiry-price">Price on request <small>{{ $store->get('currency') }}</small></span>
            @else
            <div>@if($product->sale_price !== null)<span class="sr-only">Regular price</span><del class="old-price">{{ \App\Support\Money::display($product->price) }}</del>@endif
            <span class="price">{{ \App\Support\Money::display($product->current_price) }}</span></div>
            @endif
            @if($product->available && $product->variants->isEmpty())
            <form method="post" action="{{ route('cart.add',$product) }}">@csrf<input type="hidden" name="quantity" value="1">
                <button class="icon-button" aria-label="Add {{ $product->name }} to cart" title="Add to cart"><x-icon name="shopping-cart" /></button>
            </form>
            @elseif($product->price !== null)<a class="icon-button" href="{{ route('products.show',$product) }}" aria-label="{{ $product->sale_price !== null ? 'Sale · ' : '' }}View {{ $product->name }}"><x-icon name="arrow-up-right" /></a>@endif
        </div>
        <x-product-whatsapp :product="$product" compact />
    </div>
</article>
