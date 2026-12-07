@extends('layouts.owner')
@section('title',$product->exists ? 'Edit product' : 'Add product')
@section('subtitle',$product->exists ? $product->name : 'Create a new listing for your storefront.')
@section('primary')
<a class="btn btn-outline" href="{{ route('owner.products') }}"><x-icon name="arrow-left" /> Products</a>
@if($product->exists && $product->active)<a class="btn btn-outline" href="{{ route('products.show',$product) }}"><x-icon name="external-link" /> View listing</a>@endif
@endsection
@section('content')
@php($money = \App\Support\Money::class)
<div class="stack-lg">
    <form class="product-editor" id="product-editor" action="{{ $product->exists ? route('owner.products.update',$product->id) : route('owner.products.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        @if($product->exists) @method('PATCH') @endif
        <div class="stack-lg">
            <section class="panel stack" aria-labelledby="product-details-heading">
                <h2 id="product-details-heading">Product details</h2>
                <x-field label="Product name" name="name" required maxlength="150" :value="$product->name" />
                <div class="two">
                    <x-field label="SKU" name="sku" required maxlength="80" :value="$product->sku" />
                    <x-field label="Barcode (optional)" name="barcode" maxlength="80" :value="$product->barcode" />
                    <label class="field">Category<select name="category_id" required><option value="">Choose a category</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id',$product->category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                    <label class="field">Brand<select name="brand_id"><option value="">No brand</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected(old('brand_id',$product->brand_id) == $brand->id)>{{ $brand->name }}</option>@endforeach</select></label>
                </div>
                <x-field label="Short description" name="summary" required maxlength="500" :value="$product->summary" />
                <x-field label="Full description" name="description" type="textarea" required maxlength="15000" :value="$product->description" />
                <details class="editor-advanced"><summary>Specifications and search settings</summary>
                    <div class="stack editor-details">
                        <x-field label="Specifications (one name and value per line, separated by a colon)" name="specs" type="textarea" maxlength="4000" :value="collect($product->specifications)->map(fn($v,$k)=>$k.': '.$v)->implode(PHP_EOL)" />
                        <x-field label="Custom URL slug" name="slug" maxlength="100" :value="$product->slug" />
                        <x-field label="Search title" name="seo_title" maxlength="100" :value="$product->seo_title" />
                        <x-field label="Search description" name="seo_description" maxlength="200" :value="$product->seo_description" />
                    </div>
                </details>
            </section>
            <section class="panel stack" aria-labelledby="product-media-heading">
                <h2 id="product-media-heading">Product images</h2>
                <div class="editor-upload">
                    <span class="tile-icon"><x-icon name="upload" /></span>
                    <x-field label="Upload product photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple data-product-photos />
                    <small>JPEG, PNG or WebP up to 4 MB each. Select photos, then save the product to upload them.</small>
                    @if($product->images->isNotEmpty())<a class="text-link" href="#product-gallery">Manage current photos</a>@endif
                    <div class="editor-previews" data-product-previews aria-live="polite" hidden></div>
                </div>
            </section>
            <section class="panel stack" aria-labelledby="product-pricing-heading">
                <h2 id="product-pricing-heading">Pricing and inventory</h2>
                <p class="muted">Edit the regular or sale price and save to update the storefront. Leave the regular price blank to take enquiries.</p>
                <div class="two">
                    <x-field label="Regular price (ZAR)" name="price" type="number" min="0" step=".01" :value="$product->price !== null ? $money::decimal($product->price) : ''" />
                    <x-field label="Sale price (ZAR, optional)" name="sale_price" type="number" min="0" step=".01" :value="$product->sale_price !== null ? $money::decimal($product->sale_price) : ''" />
                    @can('payments')<x-field label="Cost price (private)" name="cost_price" type="number" min="0" step=".01" :value="$product->cost_price !== null ? $money::decimal($product->cost_price) : ''" />@endcan
                    @can('inventory')@if($product->variants->isEmpty())<x-field label="Available stock" name="stock" type="number" min="0" :value="$product->stock ?? 0" />@endif @endcan
                    <x-field label="Low-stock alert threshold" name="low_stock" type="number" min="0" required :value="$product->low_stock" />
                </div>
                <details class="editor-advanced"><summary>Shipping measurements</summary><div class="two editor-details">
                    <x-field label="Weight (grams)" name="weight_grams" type="number" min="0" :value="$product->weight_grams ?? 0" />
                    <x-field label="Dimensions" name="dimensions" :value="$product->dimensions" />
                </div></details>
            </section>
        </div>
        <aside class="panel stack editor-publish">
            <div class="actions justify-between"><h2>Visibility</h2><span class="tag {{ $product->active ? 'tag-green' : '' }}">{{ $product->active ? 'Published' : 'Draft' }}</span></div>
            <x-check label="Publish in storefront" name="active" :checked="$product->active" />
            <small>Leave this unchecked to save a draft.</small>
            <x-check label="Feature on homepage" name="featured" :checked="$product->featured" />
            <button class="btn btn-primary">Save product</button>
        </aside>
    </form>
    @if($product->exists)
        @if($product->images->isNotEmpty())
        <section class="panel stack" id="product-gallery">
            <h2>Product gallery</h2>
            <p class="muted">Choose the cover shown on shop cards, or remove any photo from this product.</p>
            <div class="actions items-start">
                @foreach($product->images as $picture)
                    <div class="stack">
                        <img class="size-24 rounded-lg object-contain" src="{{ asset($picture->path) }}" alt="{{ $picture->alt }}">
                        @if($loop->first)
                            <span class="tag tag-green">Cover photo</span>
                        @else
                            <form method="post" action="{{ route('owner.products.images.cover', [$product->id, $picture]) }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-outline btn-small">Make cover</button>
                            </form>
                        @endif
                        <form method="post" action="{{ route('owner.products.images.delete', [$product->id, $picture]) }}" data-confirm="Remove this product image?">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline btn-small">Remove image</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>
        @endif
        <section class="panel stack"><h2>Variations</h2><p class="muted">Add options such as size or colour with their own SKU and inventory.</p>
        @foreach($product->variants as $variant)<details><summary class="font-semibold cursor-pointer">{{ $variant->name }} · {{ $variant->sku }}</summary>@include('owner.variant',['variant'=>$variant])</details>@endforeach
        <details><summary class="font-semibold cursor-pointer">Add variation</summary>@include('owner.variant',['variant'=>null])</details></section>
    @endif
</div>
@endsection
