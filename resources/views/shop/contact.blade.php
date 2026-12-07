@extends('layouts.store')
@inject('store', 'App\Support\StoreSettings')
@section('title','Contact')
@section('content')
<div class="wrap page-content"><header class="page-head"><div class="crumbs"><a href="{{ route('home') }}">Home</a> / Contact</div><h1>Contact us</h1><p class="lead">Ask about a product, order or IT support request.</p></header>
<div class="layout-side"><form class="panel stack" method="post" action="{{ route('contact.send') }}">@csrf
<h2>Send a message</h2>
<div class="two"><x-field label="Your name" name="name" required autocomplete="name" :value="auth()->user()?->name" /><x-field label="Email address" name="email" type="email" required autocomplete="email" :value="auth()->user()?->email" /></div>
<x-field label="Subject" name="subject" required maxlength="150" /><x-field label="Message" name="message" type="textarea" required minlength="10" maxlength="3000" />
<x-check label="You may use these details to reply to my message." name="consent" required />
<div><button class="btn btn-primary">Send message</button></div></form>
<aside class="panel stack"><h2>Customer support</h2>
@if($store->get('email'))<a class="text-link" href="mailto:{{ $store->get('email') }}"><x-icon name="mail" /> {{ $store->get('email') }}</a>@endif
@if($store->get('phone'))<a class="text-link" href="tel:{{ preg_replace('/[^0-9+]/','',$store->get('phone')) }}"><x-icon name="phone" /> {{ $store->get('phone') }}</a>@endif
@if($store->get('hours'))<p><x-icon name="clock" /> {{ $store->get('hours') }}</p>@endif
@if($store->get('address'))<p><x-icon name="map-pin" /> {{ $store->get('address') }}</p>@endif
@if($chat = $store->whatsapp('Hi, I have a question about your store.'))<a class="btn btn-outline" href="{{ $chat }}" target="_blank" rel="noopener noreferrer">Chat on WhatsApp</a>@endif
<a class="text-link" href="{{ route('bookings.create') }}">Request IT support</a>
</aside></div></div>
@endsection
