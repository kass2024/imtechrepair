@extends('layouts.store')
@inject('store', 'App\Support\StoreSettings')
@section('head')
<script nonce="{{ Vite::cspNonce() }}" type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'Organization','name'=>$store->get('name'),'url'=>route('home')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection
@section('content')
<div class="wrap retail-home">
    <div class="store-showcase">
        <section class="hero" x-data="carousel" data-slides="{{ 1 + $banners->count() }}" aria-label="Store highlights">
            <img class="hero-photo" src="{{ asset('images/technology-hero.webp') }}" alt="" fetchpriority="high" data-index="0" x-show="active">
            <div class="hero-copy" data-index="0" x-show="active">
                <span class="eyebrow"><x-icon name="cpu" /> Electronics &amp; IT support</span>
                <h1>Better tech.<br><span>Better support.</span></h1>
                <p>Shop laptops, storage and accessories, or book a technician for your home or business.</p>
                <div class="actions">
                    <a class="btn retail-cta" href="{{ route('shop') }}">Shop products</a>
                    <a class="btn btn-inverse" href="{{ route('bookings.create') }}">Book IT support</a>
                </div>
            </div>
            @foreach($banners as $banner)
                @if($banner->image)<img class="hero-photo" src="{{ asset($banner->image) }}" alt="" data-index="{{ $loop->iteration }}" x-show="active" x-cloak>@endif
                <div class="hero-copy" data-index="{{ $loop->iteration }}" x-show="active" x-cloak>
                    <h2 class="showcase-title">{{ $banner->title }}</h2><p>{{ $banner->description }}</p>
                    <a class="btn retail-cta" href="{{ route($banner->destination) }}">{{ ['shop'=>'Shop products','services'=>'View services','bookings.create'=>'Book IT support'][$banner->destination] }}</a>
                </div>
            @endforeach
            @if($banners->isNotEmpty())<div class="carousel-controls"><button type="button" @click="previous" aria-label="Previous promotion"><x-icon name="chevron-left" /></button><button type="button" @click="next" aria-label="Next promotion"><x-icon name="chevron-right" /></button></div>@endif
        </section>

        <div class="showcase-links">
            <a class="showcase-link showcase-deals" href="{{ route('shop', $deals->isNotEmpty() ? ['deals'=>1] : []) }}">
                <span class="showcase-symbol"><x-icon :name="$deals->isNotEmpty() ? 'tag' : 'shopping-bag'" /></span>
                <span><strong>{{ $deals->isNotEmpty() ? 'Tech deals' : 'Shop the catalog' }}</strong><span>{{ $deals->isNotEmpty() ? 'Shop products on sale' : 'Browse products and ask for a quote' }}</span></span>
                <x-icon name="chevron-right" />
            </a>
            <a class="showcase-link showcase-support" href="{{ route('services') }}">
                <span class="showcase-symbol"><x-icon name="wrench" /></span>
                <span><strong>IT repairs &amp; support</strong><span>Workshop, remote and on-site help</span></span>
                <x-icon name="chevron-right" />
            </a>
        </div>
    </div>

    @if($categories->isNotEmpty())
    <section class="shop-shelf" id="categories">
        <header class="section-heading"><h2>Shop by category</h2><a href="{{ route('shop') }}#filters" class="text-link">All categories</a></header>
        <div class="cat-grid">
            @foreach($categories as $category)
                <a href="{{ route('shop',['category'=>$category->slug]) }}" class="cat-card">
                    <span class="category-art">
                        @if(in_array($category->slug, ['laptops','monitors','accessories','storage','networking','cables'], true))
                            <img width="240" height="240" src="{{ asset('images/categories/'.$category->slug.'.webp') }}" alt="" decoding="async">
                        @else
                            <x-icon :name="$category->icon" />
                        @endif
                    </span>
                    <span>{{ $category->name }}</span>
                </a>
            @endforeach
        </div>
    </section>
    @endif

    <x-accessory-showcase />
    <x-repair-showcase :services="$repairs" />

    @foreach(['Featured products'=>$featured,'Current deals'=>$deals,'Explore the catalog'=>$new,'Best sellers'=>$bestsellers] as $name=>$products)
        @if($products->isNotEmpty())
        <section class="section retail-products">
            <header class="section-heading"><h2>{{ $name }}</h2><a class="btn btn-outline btn-small" href="{{ route('shop', $name === 'Current deals' ? ['deals'=>1] : []) }}">{{ $name === 'Current deals' ? 'Shop all deals' : 'Browse catalog' }}</a></header>
            <div class="product-grid">@foreach($products as $product)<x-product-card :product="$product" />@endforeach</div>
        </section>
        @endif
    @endforeach

    @if($brands->isNotEmpty())
        <section class="section"><header class="section-heading"><h2>Browse by brand</h2></header><div class="actions">@foreach($brands as $brand)<a class="btn btn-outline" href="{{ route('shop',['brand'=>$brand->slug]) }}">{{ $brand->name }}</a>@endforeach</div></section>
    @endif

    <section class="trust-strip" aria-label="Shopping and support information">
        @foreach([['shield-check','Secure checkout','Payment options at checkout'],['truck','Delivery & collection','Choose an available option'],['headphones','IT support','Remote or on-site assistance'],['map-pin','South Africa','Prices in '.$store->get('currency')]] as [$icon,$label,$desc])
            <div class="trust-piece"><x-icon :name="$icon" /><div><strong>{{ $label }}</strong><span>{{ $desc }}</span></div></div>
        @endforeach
    </section>
</div>
@endsection
