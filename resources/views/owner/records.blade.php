@extends('layouts.owner')
@section('title',$title)
@section('content')
<section class="panel stack">
@forelse($items as $item)
<article class="stack border-b border-border pb-4 last:border-b-0">
@if($kind === 'reviews')
    <h3>{{ $item->product->name }}</h3><p>{{ $item->user->name }} · {{ $item->rating }} / 5</p><p>{{ $item->body }}</p>
    <form method="post" action="{{ route('owner.reviews.update',$item) }}">@csrf @method('PATCH')<input type="hidden" name="approved" value="{{ $item->approved ? 0 : 1 }}"><button class="btn btn-outline btn-small">{{ $item->approved ? 'Hide review' : 'Approve review' }}</button></form>
@elseif($kind === 'customers' || $kind === 'users')
    <h3>{{ $item->name }}</h3><p>{{ $item->email }} @if($item->phone) · {{ $item->phone }} @endif</p>
    @if($kind === 'customers')<p class="muted">{{ $item->orders_count }} orders · {{ $item->bookings_count }} bookings @if($item->deletion_requested_at) · Deletion requested @endif</p>
    @else
    <p class="muted">{{ $item->roles->pluck('name')->implode(', ') ?: 'Customer' }} · {{ $item->two_factor_confirmed_at ? 'Authenticator active' : 'Authenticator pending' }}</p>
    @if(!$item->is(auth()->user()) && !$item->roles->contains('name','Super Administrator'))
    <form method="post" action="{{ route('owner.users.update',$item) }}" class="stack" data-confirm="Change this user's staff access?">@csrf @method('PATCH')
        <div class="actions">@foreach($roles as $role)<label class="check"><input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked($item->roles->contains('id',$role->id))>{{ $role->name }}</label>@endforeach</div>
        <div><button class="btn btn-outline btn-small">Save roles</button></div></form>
    @endif
    @endif
@elseif($kind === 'subscribers')
    <h3>{{ $item->email }}</h3><p>{{ $item->unsubscribed_at ? 'Unsubscribed' : 'Subscribed' }} · {{ $item->consented_at->timezone(config('store.timezone'))->format('j M Y, H:i') }}</p>
@elseif($kind === 'audit')
    <h3>{{ $item->action }}</h3><p>{{ $item->subject }}{{ $item->subject_id ? ' #'.$item->subject_id : '' }} · User {{ $item->user_id ?? 'system' }} · {{ $item->created_at->timezone(config('store.timezone'))->format('j M Y, H:i') }}</p>
@endif
</article>
@empty<p class="muted">No records yet.</p>@endforelse
{{ $items->links() }}</section>
@endsection
