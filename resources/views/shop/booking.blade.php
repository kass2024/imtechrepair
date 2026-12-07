@extends('layouts.store', ['whatsappMessage'=>'Hi, I would like to request IT support.'])
@inject('store', 'App\Support\StoreSettings')
@section('title','Book IT support')
@section('content')
<div class="wrap page-content"><header class="page-head"><div class="crumbs"><a href="{{ route('services') }}">IT services</a> / Book support</div><h1>Book IT support</h1><p class="lead">Describe the issue and we’ll contact you to confirm availability and discuss the work.</p></header>
@if($services->isEmpty())<x-empty icon="calendar" title="Bookings are temporarily unavailable"><a class="text-link" href="{{ route('contact') }}">Contact us</a></x-empty>
@else<div class="layout-side">
<form class="panel stack" method="post" action="{{ route('bookings.store') }}" enctype="multipart/form-data">
@csrf<h2>Support request</h2>
@php
    $modes = \App\Models\Booking::MODES;
    $selectedService = old('service_offering_id') ? $services->firstWhere('id', old('service_offering_id')) : $services->firstWhere('slug', request('service'));
    $selectedMode = old('mode') ?? collect(array_keys($modes))->first(fn ($mode) => $selectedService?->{$mode}) ?? 'remote';
@endphp
<div class="field"><label for="booking-service">Service</label><select id="booking-service" name="service_offering_id" required><option value="">Choose a service</option>
@foreach($services as $service)<option value="{{ $service->id }}" data-remote="{{ (int)$service->remote }}" data-onsite="{{ (int)$service->onsite }}" data-workshop="{{ (int)$service->workshop }}" @selected($selectedService?->id === $service->id)>{{ $service->name }}</option>@endforeach</select></div>
<div class="field"><label for="booking-mode">Assistance mode</label><select id="booking-mode" name="mode" data-booking-mode required>@foreach($modes as $mode=>$label)<option value="{{ $mode }}" @selected($selectedMode === $mode)>{{ $label }}</option>@endforeach</select></div>
<div class="stack" data-onsite-fields @if($selectedMode !== "onsite") hidden @endif>
<x-field label="Service address" name="address" maxlength="250" />
</div>
<div data-booking-time @if($selectedMode === "remote") hidden @endif><x-field label="Preferred date and time (South Africa)" name="preferred_at" type="datetime-local" /></div>
@if($store->get('address'))
    <p data-workshop-note @if($selectedMode !== "workshop") hidden @endif>Workshop drop-off at <a class="text-link" href="{{ $store->directionsUrl() }}" target="_blank" rel="noopener noreferrer">{{ $store->get('address') }}</a>.</p>
@endif
<x-field label="Your name" name="name" required :value="auth()->user()?->name" autocomplete="name" />
<div class="two"><x-field label="Email address" name="email" type="email" required :value="auth()->user()?->email" autocomplete="email" /><x-field label="Phone number" name="phone" type="tel" required :value="auth()->user()?->phone" autocomplete="tel" /></div>
<x-field label="Describe the issue" name="issue" type="textarea" required minlength="10" maxlength="3000" />
<x-field label="Photo (optional, JPG, PNG or WebP, up to 4 MB)" name="photo" type="file" accept="image/jpeg,image/png,image/webp" />
<x-check label="You may use these details to respond to my request." name="consent" required />
<div><button class="btn btn-primary">Submit support request</button></div>
</form><aside class="panel stack"><div class="stack" data-callout-info @if($selectedMode === "workshop") hidden @endif><h2>On-site call-out</h2><p class="price">{{ \App\Support\Money::display((int)$store->get('callout_fee')) }}</p><p>{{ $store->get('callout_terms') }}</p>
<span class="tag" data-fee-summary @if($selectedMode !== "onsite") hidden @endif>On-site fee applies to this request</span></div>
<div class="stack" data-workshop-info @if($selectedMode !== "workshop") hidden @endif><h2>At the workshop</h2><p>We will confirm when you can bring in your device and discuss any repair costs with you.</p></div>
<p class="muted">Your preferred time is a request. We’ll confirm the appointment with you.</p></aside>
</div>@endif
</div>
@endsection
