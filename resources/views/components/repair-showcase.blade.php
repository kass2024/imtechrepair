@props(['services', 'heading' => 'Computer repairs'])
@if($services->isNotEmpty())
<section class="section repairs-section" aria-labelledby="repairs-title">
    <header class="section-heading">
        <div><h2 id="repairs-title">{{ $heading }}</h2><p>Cape Town City Centre workshop</p></div>
        @if(!request()->routeIs('services'))<a class="btn btn-primary" href="{{ route('services') }}">All repair services</a>@endif
    </header>
    <div class="repairs-grid">
        @foreach($services as $repair)
            <article class="repair-card">
                <img width="480" height="330" loading="lazy" decoding="async" src="{{ asset('images/essentials/'.config('storefront.repair_photos')[$repair->slug].'.webp') }}" alt="">
                <div class="repair-copy">
                    <h3>{{ $repair->name }}</h3>
                    <p>{{ $repair->description }}</p>
                    <a class="text-link" href="{{ route('bookings.create',['service'=>$repair->slug]) }}" aria-label="Book repair: {{ $repair->name }}">Book repair <x-icon name="chevron-right" /></a>
                </div>
            </article>
        @endforeach
    </div>
</section>
@endif
