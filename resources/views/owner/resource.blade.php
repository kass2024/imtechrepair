@extends('layouts.owner')
@section('title',$title)
@section('content')
<div class="stack-lg">
@if(isset($records))
<section class="panel stack"><h2>Existing entries</h2>
<div class="table-wrap"><table><thead><tr><th>{{ ucfirst($label) }}</th><th>Visibility</th></tr></thead><tbody>
@forelse($records as $row)<tr><td><a class="text-link" href="{{ route('owner.resource.edit',[$resource,$row->id]) }}">{{ $row->{$label} }}</a></td><td>{{ $row->active !== null ? ($row->active ? 'Active' : 'Inactive') : ($row->published !== null ? ($row->published ? 'Published' : 'Draft') : 'Available') }}</td></tr>
@empty<tr><td colspan="2">No entries yet.</td></tr>@endforelse</tbody></table></div>{{ $records->links() }}
</section>
@else<a class="text-link" href="{{ route('owner.resource',$resource) }}">Back to {{ strtolower($title) }}</a>@endif
@php($record = $record ?? null)
@php($money = \App\Support\Money::class)
<form class="panel stack" method="post" enctype="multipart/form-data" action="{{ route('owner.resource.save',[$resource,$record?->id]) }}">
@csrf<h2>{{ $record ? 'Edit entry' : 'Add entry' }}</h2>
@if($resource !== 'coupons')<x-field :label="ucfirst($label)" :name="$label" required :value="$record?->{$label}" />@endif
@if(in_array($resource,['categories','brands','services','pages'],true))
<x-field label="URL slug" name="slug" required placeholder="example-slug" :value="$record?->slug" />@endif
@if(in_array($resource,['categories','services'],true))
<label class="field">Icon<select name="icon"><option value="">Default icon</option>@foreach(['laptop','monitor','headphones','hard-drive','router','cable','cpu','printer','wrench','map-pin','phone','download','settings','keyboard','mouse'] as $icon)
<option value="{{ $icon }}" @selected(old('icon',$record?->icon) === $icon)>{{ ucfirst(str_replace('-',' ',$icon)) }}</option>@endforeach</select></label>
@endif
@if($resource === 'categories')
<label class="field">Parent category<select name="parent_id"><option value="">Top-level category</option>
@foreach(\App\Models\Category::whereNull('parent_id')->where('id','!=',$record?->id ?? 0)->orderBy('name')->get() as $category)<option value="{{ $category->id }}" @selected(old('parent_id',$record?->parent_id) == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
@endif
@if(in_array($resource,['services','banners'],true))<x-field label="Description" name="description" type="textarea" :value="$record?->description" :required="$resource === 'services'" />@endif
@if($resource === 'services')<x-check label="Offer remote or phone assistance" name="remote" :checked="$record?->remote ?? true" /><x-check label="Offer on-site visits" name="onsite" :checked="$record?->onsite ?? true" /><x-check label="Accept in-store workshop bookings" name="workshop" :checked="$record?->workshop ?? false" />@endif
@if($resource === 'banners')
    @if($record?->image)<img class="max-w-64 rounded-lg" src="{{ asset($record->image) }}" alt="Current banner">@endif
    <x-field label="Banner image (JPG, PNG, WebP)" name="photo" type="file" accept="image/jpeg,image/png,image/webp" />
    <label class="field">Destination<select name="destination">@foreach(['shop'=>'Shop','services'=>'IT services','bookings.create'=>'Book support'] as $key=>$name)<option value="{{ $key }}" @selected(old('destination',$record?->destination) === $key)>{{ $name }}</option>@endforeach</select></label>
    <x-field label="Display order" name="position" type="number" required min="0" max="5000" :value="$record?->position ?? 0" />
@endif
@if($resource === 'pages')
    <x-field label="Page text" name="body" type="textarea" required :value="$record?->body" />
    <x-check label="Publish this page after review" name="published" :checked="$record?->published ?? false" />
@endif
@if($resource === 'shipping')
    <label class="field">Method<select name="type"><option value="delivery" @selected(old('type',$record?->type) === 'delivery')>Delivery</option><option value="pickup" @selected(old('type',$record?->type) === 'pickup')>Collection</option></select></label>
    <div class="two"><x-field label="Base price" name="price" type="number" min="0" step=".01" required :value="$money::decimal($record?->price ?? 0)" />
    <x-field label="Price per kilogram" name="per_kilogram" type="number" min="0" step=".01" :value="$money::decimal($record?->per_kilogram ?? 0)" />
    <x-field label="Free from order value" name="free_from" type="number" min="0" step=".01" :value="$record?->free_from !== null ? $money::decimal($record->free_from) : ''" /></div>
    <fieldset class="stack"><legend class="font-semibold">Delivery provinces</legend><small>Leave all choices clear for nationwide delivery.</small>
    <div class="two">@foreach(config('store.provinces') as $province)<label class="check"><input type="checkbox" name="provinces[]" value="{{ $province }}" @checked(in_array($province,old('provinces',$record?->provinces ?? []),true))> {{ $province }}</label>@endforeach</div></fieldset>
@endif
@if($resource === 'coupons')
    <x-field label="Code (uppercase)" name="code" required :value="$record?->code" />
    <label class="field">Discount type<select name="type"><option value="fixed" @selected(old('type',$record?->type) === 'fixed')>Fixed amount</option><option value="percent" @selected(old('type',$record?->type) === 'percent')>Percentage</option></select></label>
    <div class="two"><x-field label="Discount amount or percentage" name="amount" required type="number" min=".01" step=".01" :value="$record ? $money::decimal($record->amount) : ''" />
    <x-field label="Minimum subtotal" name="minimum" type="number" min="0" step=".01" :value="$record ? $money::decimal($record->minimum) : ''" />
    <x-field label="Maximum orders" name="max_uses" type="number" min="1" :value="$record?->max_uses" />
    <x-field label="Last valid date (South Africa)" name="expires_at" type="date" :value="$record?->expires_at?->timezone(config('store.timezone'))->toDateString()" /></div>
@endif
@if(in_array($resource,['services','banners','shipping','coupons'],true))<x-check label="Active" name="active" :checked="$record?->active ?? false" />@endif
<div><button class="btn btn-primary">Save entry</button></div>
</form>
</div>
@endsection
