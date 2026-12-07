@extends('layouts.owner')
@section('title',$product->exists ? 'Edit product' : 'Add product')
@section('content')
@php($money = \App\Support\Money::class)
<div class="stack-lg"><a class="text-link" href="{{ route('owner.products') }}">Back to products</a>
<form class="panel stack" action="{{ $product->exists ? route('owner.products.update',$product->id) : route('owner.products.store') }}" method="post" enctype="multipart/form-data">
    @csrf @if($product->exists) @method('PATCH') @endif
    <h2>Product details</h2>
    <div class="two"><x-field label="Name" name="name" required :value="$product->name" /><x-field label="URL slug (optional)" name="slug" :value="$product->slug" /></div>
    <div class="two"><x-field label="SKU" name="sku" required :value="$product->sku" /><x-field label="Barcode" name="barcode" :value="$product->barcode" /></div>
    <div class="two"><label class="field">Category<select name="category_id" required><option value="">Choose a category</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id',$product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></label>
    <label class="field">Brand<select name="brand_id"><option value="">No brand</option>@foreach($brands as $b)<option value="{{ $b->id }}" @selected(old('brand_id',$product->brand_id) == $b->id)>{{ $b->name }}</option>@endforeach</select></label></div>
    <x-field label="Short description" name="summary" required maxlength="500" :value="$product->summary" />
    <x-field label="Description" name="description" type="textarea" required :value="$product->description" />
    <x-field label="Specifications (one Name: value per line)" name="specs" type="textarea" :value="collect($product->specifications)->map(fn($v,$k)=>$k.': '.$v)->implode(PHP_EOL)" />
    <h2>Pricing and stock</h2>
    <div class="two"><x-field label="Regular price" name="price" type="number" min="0" step=".01" required :value="$product->price !== null ? $money::decimal($product->price) : ''" />
    <x-field label="Sale price" name="sale_price" type="number" min="0" step=".01" :value="$product->sale_price !== null ? $money::decimal($product->sale_price) : ''" /></div>
    <div class="two">
    @can('payments')<x-field label="Cost price (private)" name="cost_price" type="number" min="0" step=".01" :value="$product->cost_price !== null ? $money::decimal($product->cost_price) : ''" />@endcan
    @can('inventory')@if($product->variants->isEmpty())<x-field label="Available stock" name="stock" type="number" min="0" :value="$product->stock ?? 0" />@endif @endcan
    <x-field label="Low stock threshold" name="low_stock" type="number" min="0" required :value="$product->low_stock" />
    <x-field label="Weight (grams)" name="weight_grams" type="number" min="0" :value="$product->weight_grams ?? 0" />
    <x-field label="Dimensions" name="dimensions" :value="$product->dimensions" />
    </div>
    <h2>Media and visibility</h2>
    <x-field label="Add photos (JPG, PNG, WebP)" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple />
    <div class="two"><x-field label="Search title" name="seo_title" :value="$product->seo_title" /><x-field label="Search description" name="seo_description" :value="$product->seo_description" /></div>
    <x-check label="Publish in storefront" name="active" :checked="$product->active" /><x-check label="Feature on homepage" name="featured" :checked="$product->featured" />
    <div><button class="btn btn-primary">Save product</button></div>
</form>
@if($product->exists)
    @if($product->images->isNotEmpty())<section class="panel stack"><h2>Product gallery</h2><div class="actions">
        @foreach($product->images as $picture)<form class="stack" method="post" action="{{ route('owner.products.images.delete',[$product->id,$picture]) }}" data-confirm="Remove this product image?">@csrf @method('DELETE')
        <img class="size-24 rounded-lg object-cover" src="{{ asset($picture->path) }}" alt="{{ $picture->alt }}"><button class="btn btn-outline btn-small">Remove image</button></form>@endforeach
    </div></section>@endif
    <section class="panel stack"><h2>Variations</h2><p class="muted">Add options such as size or colour with their own SKU and inventory.</p>
    @foreach($product->variants as $variant)<details><summary class="font-semibold cursor-pointer">{{ $variant->name }} · {{ $variant->sku }}</summary>@include('owner.variant',['variant'=>$variant])</details>@endforeach
    <details><summary class="font-semibold cursor-pointer">Add variation</summary>@include('owner.variant',['variant'=>null])</details></section>
@endif
</div>
@endsection
