@extends('layouts.owner')
@section('title','Products')
@section('content')
<section class="panel stack">
<div class="actions justify-between"><form method="get" class="actions items-end"><x-field label="Search name or SKU" name="q" type="search" :value="$query" /><button class="btn btn-outline">Search</button></form>
<a class="btn btn-primary" href="{{ route('owner.products.create') }}">Add product</a></div>
<div class="table-wrap"><table><thead><tr><th>Product</th><th>SKU</th><th>Category</th><th>Price</th><th>Availability</th></tr></thead><tbody>
@forelse($products as $product)<tr><td><a class="text-link" href="{{ route('owner.products.edit',$product->id) }}">{{ $product->name }}</a><p>{{ $product->active ? 'Published' : 'Hidden' }}</p></td><td>{{ $product->sku }}</td><td>{{ $product->category->name }}</td><td>{{ \App\Support\Money::display($product->current_price) }}</td><td>{{ $product->variants->isEmpty() ? $product->stock : $product->variants->sum('stock') }}</td></tr>
@empty<tr><td colspan="5">No matching products.</td></tr>@endforelse
</tbody></table></div>{{ $products->links() }}
</section>
@endsection
