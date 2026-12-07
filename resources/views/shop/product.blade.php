@extends('layouts.store', ['whatsappMessage' => 'Hi, I have a question about '.$product->name.' ('.$product->sku.').'])
@inject('store', 'App\Support\StoreSettings')
@section('title', $product->seo_title ?: $product->name)
@section('description', $product->seo_description ?: $product->summary)
@section('ogtype','product')
@section('head')
@if($product->picture)<meta property="og:image" content="{{ asset($product->picture) }}">@endif
<script nonce="{{ Vite::cspNonce() }}" type="application/ld+json">{!! json_encode($structured, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) !!}</script>
<script nonce="{{ Vite::cspNonce() }}" type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>route('home')],['@type'=>'ListItem','position'=>2,'name'=>'Shop','item'=>route('shop')],['@type'=>'ListItem','position'=>3,'name'=>$product->name,'item'=>route('products.show',$product)]]], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection
@section('content')
<div class="wrap page-content">
    <div class="page-head"><nav class="crumbs" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a> / <a href="{{ route('shop') }}">Shop</a> / <a href="{{ route('shop',['category'=>$product->category->slug]) }}">{{ $product->category->name }}</a> / {{ $product->name }}</nav></div>
    <section class="product-main">
        <div>
            <div class="product-cover"><img data-gallery-main src="{{ asset($product->storefront_picture) }}" alt="{{ $product->images->first()?->alt ?? ($product->picture ? $product->name : 'Category illustration') }}"></div>
            @if(!$product->picture)
                <p class="product-photo-caption">Category illustration</p>
            @elseif(str_starts_with($product->images->first()?->alt ?? '', 'Illustrative photo for '))
                <p class="product-photo-caption">Illustrative photo</p>
            @endif
            @if($product->images->count() > 1)<div class="gallery">@foreach($product->images as $image)
                <button type="button" data-thumb="{{ asset($image->path) }}" data-alt="{{ $image->alt ?? $product->name }}" aria-label="View product image {{ $loop->iteration }}">
                    <img src="{{ asset($image->path) }}" alt="" loading="lazy">
                </button>
            @endforeach</div>@endif
        </div>
        <div class="stack">
            <span class="eyebrow">{{ $product->brand?->name ?? $product->category->name }}</span>
            <h1>{{ $product->name }}</h1><p class="muted">SKU {{ $product->sku }} @if($product->rating) · {{ number_format($product->rating,1) }} / 5 @endif</p>
            <p>{{ $product->summary }}</p>
            @if($product->price === null)
                <p class="enquiry-price">Price on request <small>{{ $store->get('currency') }}</small></p>
                <p>Ask about availability, exact specifications and a quote in South African rand.</p>
            @else
            <div>@if($product->sale_price !== null)<del class="old-price">{{ \App\Support\Money::display($product->price) }}</del>@endif
            <span class="price text-2xl">{{ \App\Support\Money::display($product->current_price) }}</span>@if($product->variants->isNotEmpty()) <small>Base price</small>@endif</div>
            @endif
            @if($product->available)
                <span class="tag tag-green"><span class="pip"></span> In stock</span>
                <form class="stack" method="post" action="{{ route('cart.add',$product) }}">
                    @csrf
                    @if($product->variants->isNotEmpty())<label class="field">Variation<select name="variant" required><option value="">Select an option</option>@foreach($product->variants->where('active',true) as $variant)
                        <option value="{{ $variant->id }}" @selected(old('variant') == $variant->id) @disabled($variant->stock < 1)>{{ $variant->name }} · {{ \App\Support\Money::display($variant->price ?? $product->current_price) }}{{ $variant->stock < 1 ? ' (out of stock)' : '' }}</option>
                    @endforeach</select></label>@endif
                    <div class="actions items-end"><div class="w-24"><x-field label="Quantity" name="quantity" type="number" min="1" max="50" required :value="1" /></div><button class="btn btn-primary"><x-icon name="shopping-cart" /> Add to cart</button><button class="btn btn-outline" name="intent" value="checkout">Buy now</button></div>
                </form>
            @elseif($product->price !== null) <x-status value="out_of_stock" /> @endif
            <div><x-product-whatsapp :product="$product" /></div>
            <form method="post" action="{{ route('wishlist.toggle',$product) }}">@csrf<button class="btn btn-outline"><x-icon name="heart" /> {{ $saved ? 'Remove from wishlist' : 'Save to wishlist' }}</button></form>
        </div>
    </section>
    <div class="two section">
        <section class="panel"><h2>Product details</h2><p class="whitespace-pre-line">{{ $product->description }}</p></section>
        @if($product->specifications)<section class="panel"><h2>Specifications</h2><dl class="dl-rows">@foreach($product->specifications as $name=>$value)<div><dt>{{ $name }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl></section>@endif
    </div>
    <section class="panel stack"><h2>Customer reviews</h2>
        @forelse($reviews as $review)<article><strong>{{ Str::before($review->user->name,' ') }} · {{ $review->rating }} / 5</strong><p>{{ $review->body }}</p></article>
        @empty<p class="muted">No approved reviews yet.</p>@endforelse
        {{ $reviews->links() }}
        @if(auth()->user()?->hasVerifiedEmail() && auth()->user()->orders()->where('status','delivered')->whereHas('items',fn($q)=>$q->where('product_id',$product->id))->exists())
        <form class="stack" action="{{ route('reviews.store',$product) }}" method="post">@csrf
            <label class="field">Rating<select name="rating" required>@foreach([5,4,3,2,1] as $rating)<option value="{{ $rating }}">{{ $rating }} / 5</option>@endforeach</select></label>
            <x-field label="Review" name="body" type="textarea" required maxlength="1200" /><div><button class="btn btn-primary">Submit review</button></div>
        </form>
        @endif
    </section>
    @foreach(['Related products'=>$related,'Recently viewed'=>$recent] as $name=>$items)
        @if($items->isNotEmpty())<section class="section"><header class="section-heading"><h2>{{ $name }}</h2></header><div class="product-grid">@foreach($items as $item)<x-product-card :product="$item" />@endforeach</div></section>@endif
    @endforeach
</div>
@endsection
