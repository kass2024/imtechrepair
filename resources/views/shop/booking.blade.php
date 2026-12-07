@extends('layouts.store', ['whatsappMessage'=>'Hi, I would like to request IT support.'])
@inject('store', 'App\Support\StoreSettings')
@section('title','Book IT support')
@section('content')
<div class="wrap page-content"><header class="page-head"><div class="crumbs"><a href="{{ route('services') }}">IT services</a> / Book support</div><h1>Book IT support</h1><p class="lead">Describe the issue and we’ll contact you to confirm availability and discuss the work.</p></header>
@if($services->isEmpty())<x-empty icon="calendar" title="Bookings are temporarily unavailable"><a class="text-link" href="{{ route('contact') }}">Contact us</a></x-empty>
@else<div class="layout-side">
<form class="panel stack" method="post" action="{{ route('bookings.store') }}" enctype="multipart/form-data">
@csrf<h2>Support request</h2>
<div class="field"><label for="booking-service">Service</label><select id="booking-service" name="service_offering_id" required><option value="">Choose a service</option>
@foreach($services as $service)<option value="{{ $service->id }}" data-remote="{{ (int)$service->remote }}" data-onsite="{{ (int)$service->onsite }}" @selected(old('service_offering_id') == $service->id || (!old('service_offering_id') && request('service') === $service->slug))>{{ $service->name }}</option>@endforeach</select></div>
<label class="field">Assistance mode<select name="mode" data-booking-mode required><option value="remote" @selected(old('mode') === 'remote')>Remote or phone assistance</option><option value="onsite" @selected(old('mode') === 'onsite')>On-site technician visit</option></select></label>
<div class="stack" data-onsite-fields>
<x-field label="Service address" name="address" maxlength="250" />
<x-field label="Preferred date and time (South Africa)" name="preferred_at" type="datetime-local" />
</div>
<x-field label="Your name" name="name" required :value="auth()->user()?->name" autocomplete="name" />
<div class="two"><x-field label="Email address" name="email" type="email" required :value="auth()->user()?->email" autocomplete="email" /><x-field label="Phone number" name="phone" type="tel" required :value="auth()->user()?->phone" autocomplete="tel" /></div>
<x-field label="Describe the issue" name="issue" type="textarea" required minlength="10" maxlength="3000" />
<x-field label="Photo (optional, JPG, PNG or WebP, up to 4 MB)" name="photo" type="file" accept="image/jpeg,image/png,image/webp" />
<x-check label="You may use these details to respond to my request." name="consent" required />
<div><button class="btn btn-primary">Submit support request</button></div>
</form><aside class="panel stack"><h2>On-site call-out</h2><p class="price">{{ \App\Support\Money::display((int)$store->get('callout_fee')) }}</p><p>{{ $store->get('callout_terms') }}</p>
<p class="muted">Your preferred time is a request. We’ll confirm the appointment with you.</p><span class="tag" data-fee-summary>On-site fee applies to this request</span></aside>
</div>@endif
</div>
@endsection
