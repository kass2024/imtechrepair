@inject('store', 'App\Support\StoreSettings')
@if($store->get('address'))
<section class="wrap footer-location" aria-labelledby="store-location-title">
    <div class="footer-location-info">
        <h2 id="store-location-title">Visit our Cape Town shop</h2>
        <address class="footer-contact-list">
            <span><x-icon name="map-pin" /> {{ $store->get('address') }}</span>
            @if($store->get('phone'))<a href="tel:{{ preg_replace('/[^+\d]/','',$store->get('phone')) }}"><x-icon name="phone" /> {{ $store->get('phone') }}</a>@endif
            @if($store->get('email'))<a href="mailto:{{ $store->get('email') }}"><x-icon name="mail" /> {{ $store->get('email') }}</a>@endif
            @if($store->get('hours'))<span><x-icon name="clock" /> {{ $store->get('hours') }}</span>@endif
        </address>
        <div><a class="btn btn-primary" href="{{ $store->directionsUrl() }}" target="_blank" rel="noopener noreferrer"><x-icon name="map-pin" /> Get directions</a></div>
    </div>
    <iframe class="footer-map" title="Map of {{ $store->get('name') }} at {{ $store->get('address') }}" src="{{ $store->mapEmbedUrl() }}" loading="lazy" referrerpolicy="no-referrer" allowfullscreen></iframe>
</section>
@endif
