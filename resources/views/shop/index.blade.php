@extends('layouts.store')
@section('title','Shop electronics')
@section('content')
<div class="wrap page-content">
    <header class="page-head"><div class="crumbs"><a href="{{ route('home') }}">Home</a> / Shop</div><h1>{{ !empty($filters['deals']) ? 'Tech deals' : 'Shop electronics' }}</h1><p class="lead">Computers, storage, networking and everyday accessories.</p></header>
    <div class="catalog-layout">
        <form method="get" action="{{ route('shop') }}" class="panel stack" id="filters">
            <h2>Filters</h2>
            <x-field label="Keyword" name="q" :value="$filters['q'] ?? ''" maxlength="100" />
            <label class="field">Category<select name="category"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>@endforeach</select></label>
            <label class="field">Brand<select name="brand"><option value="">All brands</option>@foreach($brands as $brand)<option value="{{ $brand->slug }}" @selected(($filters['brand'] ?? '') === $brand->slug)>{{ $brand->name }}</option>@endforeach</select></label>
            <x-field label="Minimum price (ZAR)" name="min" type="number" min="0" step=".01" :value="$filters['min'] ?? null" />
            <x-field label="Maximum price (ZAR)" name="max" type="number" min="0" step=".01" :value="$filters['max'] ?? null" />
            <label class="field">Rating<select name="rating"><option value="">Any rating</option>@foreach([5,4,3,2,1] as $rating)<option value="{{ $rating }}" @selected(($filters['rating'] ?? '') == $rating)>{{ $rating }} stars and up</option>@endforeach</select></label>
            <x-check label="On sale only" name="deals" :checked="(bool) ($filters['deals'] ?? false)" />
            <x-check label="In stock only" name="stock" :checked="(bool) ($filters['stock'] ?? false)" />
            <label class="field">Sort by<select name="sort">@foreach(['latest'=>'Newest','price-asc'=>'Price, low to high','price-desc'=>'Price, high to low','name'=>'Product name'] as $key=>$value)<option value="{{ $key }}" @selected(($filters['sort'] ?? 'latest') === $key)>{{ $value }}</option>@endforeach</select></label>
            <input type="hidden" name="view" value="{{ $filters['view'] ?? 'grid' }}">
            <button class="btn btn-primary">Apply filters</button><a class="text-link text-center" href="{{ route('shop') }}">Clear filters</a>
        </form>
        <div class="stack">
            <div class="actions justify-between"><p class="muted">{{ $products->total() }} {{ Str::plural('product',$products->total()) }} @if($filters['q'] ?? null) for “{{ $filters['q'] }}” @endif</p>
                <div class="actions" aria-label="Result layout">
                    <a class="icon-button" href="{{ route('shop',array_replace($filters,['view'=>'grid'])) }}" aria-label="Grid view"><x-icon name="layout-grid" /></a>
                    <a class="icon-button" href="{{ route('shop',array_replace($filters,['view'=>'list'])) }}" aria-label="List view"><x-icon name="list" /></a>
                </div>
            </div>
            @if($products->isEmpty())<x-empty icon="search" title="No products found"><p class="muted">Try a different keyword or clear your filters.</p></x-empty>
            @else<div class="product-grid @if(($filters['view'] ?? '') === 'list') products-list @endif">@foreach($products as $product)<x-product-card :product="$product" />@endforeach</div>{{ $products->links() }}@endif
        </div>
    </div>
</div>
@endsection
