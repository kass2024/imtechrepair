@extends('layouts.owner')
@section('title','Products')
@section('subtitle','Create products, manage prices, and control what appears in the storefront.')
@section('primary')
<a class="btn btn-primary" href="{{ route('owner.products.create') }}"><x-icon name="plus" /> Add product</a>
@endsection
@section('content')
<section class="panel stack">
    <form method="get" class="actions owner-filters">
        <x-field label="Search name or SKU" name="q" type="search" :value="$query" maxlength="100" />
        <div class="field"><label for="product-status">Visibility</label><select id="product-status" name="state">
            <option value="">All products</option><option value="published" @selected($state === 'published')>Published</option><option value="draft" @selected($state === 'draft')>Drafts</option>
        </select></div>
        <button class="btn btn-outline">Apply filters</button>
        @if($query || $state)<a class="text-link" href="{{ route('owner.products') }}">Clear filters</a>@endif
    </form>
    <div class="table-wrap">
        <table class="catalog-table">
            <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Available</th><th>Visibility</th></tr></thead>
            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td><a class="catalog-cell" href="{{ route('owner.products.edit',$product->id) }}">
                            <span class="catalog-thumb">@if($product->picture)<img src="{{ asset($product->picture) }}" alt="" loading="lazy" width="48" height="48">@else<x-icon name="package" />@endif</span>
                            <span><strong class="text-link">{{ $product->name }}</strong><small>{{ $product->sku }}</small></span>
                        </a></td>
                        <td>{{ $product->category->name }}</td>
                        <td>{{ $product->price === null ? 'On request' : \App\Support\Money::display($product->current_price) }}</td>
                        <td>{{ $product->variants->isEmpty() ? $product->stock : $product->variants->where('active', true)->sum('stock') }}</td>
                        <td><span class="tag {{ $product->active ? 'tag-green' : '' }}">{{ $product->active ? 'Published' : 'Draft' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5">No products match your filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->links() }}
</section>
@endsection
