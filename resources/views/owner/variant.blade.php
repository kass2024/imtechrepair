<form class="stack mt-3" action="{{ $variant ? route('owner.products.variants.update',[$product->id,$variant]) : route('owner.products.variants.store',$product->id) }}" method="post">
@csrf @if($variant) @method('PATCH') @endif
<div class="two"><x-field label="Variation name" name="name" required :value="$variant?->name" /><x-field label="Variation SKU" name="sku" required :value="$variant?->sku" /></div>
<div class="two"><x-field label="Price override" name="price" type="number" min="0" step=".01" :value="$variant?->price !== null ? \App\Support\Money::decimal($variant->price) : ''" />
@can('inventory')<x-field label="Variation stock" name="stock" type="number" min="0" :value="$variant?->stock ?? 0" />@endcan</div>
<x-check label="Sell this variation" name="active" :checked="$variant?->active ?? true" /><div><button class="btn btn-outline">Save variation</button></div>
</form>
