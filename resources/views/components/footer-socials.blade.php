@inject('store', 'App\Support\StoreSettings')
<section class="wrap footer-socials" aria-labelledby="footer-socials-title">
    <div>
        <h2 id="footer-socials-title">Follow {{ $store->get('name') }}</h2>
        @if(collect(config('storefront.social_profiles'))->contains(fn ($profile, $network) => $store->socialUrl($network) === null))
            <p>Profile links coming soon.</p>
        @endif
    </div>
    <ul class="footer-social-list">
        @foreach(config('storefront.social_profiles') as $network => [$label, $icon])
            @php($url = $store->socialUrl($network))
            <li>
                @if($url)
                    <a class="footer-social-item" href="{{ $url }}" target="_blank" rel="noopener noreferrer">
                        <span class="footer-social-symbol"><img src="{{ asset('images/social/'.$icon.'.svg') }}" width="16" height="16" alt=""></span>
                        <span>{{ $label }}</span>
                    </a>
                @else
                    <span class="footer-social-item footer-social-pending">
                        <span class="footer-social-symbol"><img src="{{ asset('images/social/'.$icon.'.svg') }}" width="16" height="16" alt=""></span>
                        <span>{{ $label }}<span class="sr-only">, link coming soon</span></span>
                    </span>
                @endif
            </li>
        @endforeach
    </ul>
</section>
