@extends('layouts.store')
@inject('store', 'App\Support\StoreSettings')
@section('title','IT services')
@section('content')
<div class="wrap page-content"><header class="page-head"><div class="crumbs"><a href="{{ route('home') }}">Home</a> / IT services</div><h1>IT support & repair</h1><p class="lead">Get help with your computers, software and network. Tell us what you need and we’ll confirm the next step.</p></header>
@if($services->isEmpty())<x-empty icon="wrench" title="Services are being updated"><a class="text-link" href="{{ route('contact') }}">Contact us</a></x-empty>
@else<div class="service-grid">@foreach($services as $service)<article class="panel service-card">
    <span class="tile-icon"><x-icon :name="$service->icon" /></span><h2>{{ $service->name }}</h2><p class="muted">{{ $service->description }}</p>
    <a class="text-link" href="{{ route('bookings.create',['service'=>$service->slug]) }}">Request this service <x-icon name="chevron-right" /></a>
</article>@endforeach</div>@endif
<section class="promo section"><div><h2>{{ \App\Support\Money::display((int)$store->get('callout_fee')) }} on-site call-out fee</h2><p>{{ $store->get('callout_terms') }}</p></div><a class="btn btn-primary" href="{{ route('bookings.create') }}">Book IT support</a></section>
</div>
@endsection
