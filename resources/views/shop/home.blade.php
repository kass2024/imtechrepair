@extends('layouts.store')
@section('head')
<script nonce="{{ Vite::cspNonce() }}" type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'Organization','name'=>app(\App\Support\StoreSettings::class)->get('name'),'url'=>route('home')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection
@section('content')
<div class="wrap">
    <section class="hero" x-data="carousel" data-slides="{{ 1 + $banners->count() }}" aria-label="Store highlights">
        <img class="hero-photo" src="{{ asset('images/technology-hero.webp') }}" alt="" fetchpriority="high" data-index="0" x-show="active">
        <div class="hero-copy" data-index="0" x-show="active">
            <span class="eyebrow"><span class="pip"></span> Electronics & IT support</span>
            <h1>Better tech.<br><span>Better support.</span></h1>
            <p>Shop electronics and computer essentials, or get hands-on IT help from a technician in South Africa.</p>
            <div class="actions">
                <a class="btn btn-primary" href="{{ route('shop') }}"><x-icon name="shopping-bag" /> Shop products</a>
                <a class="btn btn-inverse" href="{{ route('bookings.create') }}"><x-icon name="calendar-days" /> Book IT support</a>
            </div>
        </div>
        @foreach($banners as $banner)
            @if($banner->image)<img class="hero-photo" src="{{ asset($banner->image) }}" alt="" data-index="{{ $loop->iteration }}" x-show="active" x-cloak>@endif
            <div class="hero-copy" data-index="{{ $loop->iteration }}" x-show="active" x-cloak>
                <h1>{{ $banner->title }}</h1><p>{{ $banner->description }}</p>
                <a class="btn btn-primary" href="{{ route($banner->destination) }}">{{ ['shop'=>'Shop products','services'=>'View services','bookings.create'=>'Book IT support'][$banner->destination] }}</a>
            </div>
        @endforeach
        @if($banners->isNotEmpty())<div class="carousel-controls"><button type="button" @click="previous" aria-label="Previous promotion"><x-icon name="chevron-left" /></button><button type="button" @click="next" aria-label="Next promotion"><x-icon name="chevron-right" /></button></div>@endif
    </section>
    <section class="trust-strip" aria-label="Shopping and support">
        @foreach([['shield-check','Secure checkout','Payment options at checkout'],['truck','Delivery & collection','Choose an available option'],['headphones','IT support','Remote or on-site assistance'],['map-pin','South Africa','Prices in '.app(\App\Support\StoreSettings::class)->get('currency')]] as [$icon,$label,$desc])
            <div class="trust-piece"><x-icon :name="$icon" /><div><strong>{{ $label }}</strong><span>{{ $desc }}</span></div></div>
        @endforeach
    </section>
    @if($categories->isNotEmpty())
    <section class="section" id="categories">
        <header class="section-heading"><h2>Shop by category</h2><a href="{{ route('shop') }}#filters" class="text-link">All categories <x-icon name="chevron-right" /></a></header>
        <div class="cat-grid">@foreach($categories as $category)
            <a href="{{ route('shop',['category'=>$category->slug]) }}" class="cat-card"><span class="tile-icon"><x-icon :name="$category->icon" /></span>{{ $category->name }}</a>
        @endforeach</div>
    </section>
    @endif
    @foreach(['Featured products'=>$featured,'New arrivals'=>$new,'Best sellers'=>$bestsellers,'Current deals'=>$deals] as $name=>$products)
        @if($products->isNotEmpty())
        <section class="section"><header class="section-heading"><h2>{{ $name }}</h2><a class="text-link" href="{{ route('shop') }}">View shop <x-icon name="chevron-right" /></a></header>
            <div class="product-grid">@foreach($products as $product)<x-product-card :product="$product" />@endforeach</div>
        </section>
        @endif
    @endforeach
    @if($brands->isNotEmpty())<section class="section"><header class="section-heading"><h2>Browse by brand</h2></header><div class="actions">@foreach($brands as $brand)<a class="btn btn-outline" href="{{ route('shop',['brand'=>$brand->slug]) }}">{{ $brand->name }}</a>@endforeach</div></section>@endif
    <section class="promo section"><div><span class="eyebrow"><x-icon name="wrench" /> IT support & repair</span><h2>Need a hand with your tech?</h2><p class="muted">Request troubleshooting, computer repairs, network help or an on-site visit.</p></div>
        <a class="btn btn-primary" href="{{ route('services') }}">Explore IT services</a>
    </section>
</div>
@endsection
