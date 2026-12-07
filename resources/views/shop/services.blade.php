@extends('layouts.store')
@inject('store', 'App\Support\StoreSettings')
@section('title','IT services')
@section('content')
<div class="wrap page-content">
    <header class="page-head">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a> / IT services</div>
        <h1>IT support &amp; repair</h1>
        <p class="lead">Bring your device to our Cape Town workshop or arrange remote or on-site IT support.</p>
    </header>
    <x-repair-showcase :services="$repairs" heading="Workshop repairs" />
    @if($otherServices->isNotEmpty())
    <section class="section" aria-labelledby="general-services-title">
        <header class="section-heading"><h2 id="general-services-title">More IT services</h2></header>
        <div class="service-grid">
            @foreach($otherServices as $service)
                <article class="panel service-card">
                    <span class="tile-icon"><x-icon :name="$service->icon" /></span>
                    <h3>{{ $service->name }}</h3>
                    <p class="muted">{{ $service->description }}</p>
                    <a class="text-link" href="{{ route('bookings.create',['service'=>$service->slug]) }}">Request this service <x-icon name="chevron-right" /></a>
                </article>
            @endforeach
        </div>
    </section>
    @elseif($repairs->isEmpty())
        <x-empty icon="wrench" title="Services are being updated"><a class="text-link" href="{{ route('contact') }}">Contact us</a></x-empty>
    @endif
    <section class="promo section">
        <div><h2>{{ \App\Support\Money::display((int)$store->get('callout_fee')) }} on-site call-out fee</h2><p>{{ $store->get('callout_terms') }}</p></div>
        <a class="btn btn-primary" href="{{ route('bookings.create') }}">Book IT support</a>
    </section>
</div>
@endsection
