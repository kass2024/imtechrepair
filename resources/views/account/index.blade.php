@extends('layouts.store')
@section('title','Your account')
@section('content')
<div class="wrap page-content"><header class="page-head"><h1>Your account</h1><p class="lead">Orders, bookings and account settings.</p></header>
<div class="actions mb-5"><a class="btn btn-outline" href="{{ route('account.security') }}">Security</a><a class="btn btn-outline" href="{{ route('wishlist') }}">Wishlist</a>
@if($user->roles()->exists())<a class="btn btn-primary" href="{{ route('owner.dashboard') }}">Owner dashboard</a>@endif
<form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-outline">Sign out</button></form></div>
@if(!$user->hasVerifiedEmail())<div class="alert">Verify your email to use features that require a verified account. <a class="text-link" href="{{ route('verification.notice') }}">Verification details</a></div>@endif
<div class="two">
<section class="panel stack"><h2>My orders</h2>@forelse($orders as $order)<div class="actions justify-between"><a class="text-link" href="{{ route('orders.show',$order->public_token) }}">{{ $order->reference }}</a><x-status :value="$order->status" /><strong>{{ \App\Support\Money::display($order->total,$order->currency) }}</strong></div>@empty<p class="muted">Orders placed while signed in will appear here.</p>@endforelse{{ $orders->links() }}</section>
<section class="panel stack"><h2>My bookings</h2>@forelse($bookings as $booking)<div class="actions justify-between"><a class="text-link" href="{{ route('bookings.show',$booking->public_token) }}">{{ $booking->service->name }} · {{ $booking->reference }}</a><x-status :value="$booking->status" /></div>@empty<p class="muted">Support requests placed while signed in will appear here.</p>@endforelse{{ $bookings->links() }}</section>
<section class="panel stack"><h2>Profile</h2><form class="stack" method="post" action="{{ route('account.profile') }}">@csrf @method('PATCH')
<x-field label="Full name" name="name" :value="$user->name" required autocomplete="name" />
<x-field label="Email address" name="email" type="email" :value="$user->email" required autocomplete="email" :readonly="$user->roles()->exists()" />
<x-field label="Phone number" name="phone" type="tel" :value="$user->phone" autocomplete="tel" />
@if(!$user->roles()->exists())<x-field label="Current password (needed to change email)" name="password" type="password" autocomplete="current-password" />@endif
<div><button class="btn btn-primary">Save profile</button></div>
</form></section>
<section class="panel stack"><h2>Address book</h2>
@foreach($addresses as $address)
<details><summary class="font-semibold cursor-pointer">{{ $address->label }} · {{ $address->town }}</summary>
<form class="stack mt-3" action="{{ route('account.addresses.update',$address) }}" method="post">@csrf @method('PATCH') @include('account.address-fields',['address'=>$address])<button class="btn btn-outline">Update address</button></form>
<form class="mt-2" method="post" action="{{ route('account.addresses.delete',$address) }}" data-confirm="Remove this saved address?">@csrf @method('DELETE')<button class="btn btn-outline btn-small">Remove address</button></form>
</details>
@endforeach
<details @if($addresses->isEmpty()) open @endif><summary class="font-semibold cursor-pointer">Add an address</summary>
<form class="stack mt-3" action="{{ route('account.addresses.store') }}" method="post">@csrf @include('account.address-fields',['address'=>null])<button class="btn btn-primary">Save address</button></form></details>
</section>
</div>
@if(!$user->roles()->exists())<section class="panel section stack"><h2>Account deletion</h2>
@if($user->deletion_requested_at)<p>Your account deletion request is pending review.</p>
@else<form class="actions items-end" method="post" action="{{ route('account.deletion') }}" data-confirm="Submit a request to delete your account?">@csrf<x-field label="Current password" type="password" name="password" required autocomplete="current-password" /><button class="btn btn-outline">Request account deletion</button></form>@endif</section>@endif
</div>
@endsection
