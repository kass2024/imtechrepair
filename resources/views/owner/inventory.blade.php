@extends('layouts.owner')
@section('title','Inventory')
@section('content')
<div class="stack-lg">
<section class="panel stack"><h2>Available stock</h2>
@forelse($products as $product)
<details class="border-b border-border pb-3"><summary class="cursor-pointer font-semibold">{{ $product->name }} · {{ $product->variants->isEmpty() ? $product->stock : $product->variants->sum('stock') }} available</summary>
<form class="actions items-end mt-3" action="{{ route('owner.inventory.adjust',$product->id) }}" method="post">@csrf
@if($product->variants->isNotEmpty())<label class="field">Variation<select name="variant" required>@foreach($product->variants as $variant)<option value="{{ $variant->id }}">{{ $variant->name }} · {{ $variant->stock }} available</option>@endforeach</select></label>@endif
<x-field label="Quantity change" name="quantity" type="number" required placeholder="+5 or -5" />
<label class="field">Movement<select name="reason"><option value="stock_in">Stock in</option><option value="stock_out">Stock out</option><option value="adjustment">Adjustment</option></select></label>
<button class="btn btn-primary">Record movement</button></form></details>
@empty<p>No products yet.</p>@endforelse{{ $products->links() }}
</section><section class="panel stack"><h2>Movement history</h2><div class="table-wrap"><table><thead><tr><th>Product</th><th>Quantity</th><th>Reason</th><th>Date (UTC)</th></tr></thead><tbody>
@forelse($movements as $movement)<tr><td>{{ $movement->product->name }}{{ $movement->variant ? ' · '.$movement->variant->name : '' }}</td><td>{{ $movement->quantity }}</td><td>{{ ucfirst(str_replace('_',' ',$movement->reason)) }}</td><td>{{ $movement->created_at->format('j M Y H:i') }}</td></tr>
@empty<tr><td colspan="4">No movements yet.</td></tr>@endforelse</tbody></table></div>{{ $movements->links() }}</section>
</div>
@endsection
