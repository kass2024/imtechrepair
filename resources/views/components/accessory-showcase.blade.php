<section class="section essentials-section" id="essentials" aria-labelledby="essentials-title">
    <header class="section-heading">
        <div><h2 id="essentials-title">Computer accessories</h2><p class="muted">Chargers, display cables and external storage.</p></div>
        <a class="text-link" href="{{ route('shop') }}">Browse catalog</a>
    </header>
    <div class="essentials-grid">
        @foreach(config('storefront.accessories') as $accessory)
            <article class="essentials-card">
                <a class="essentials-photo" href="{{ route('shop',['category'=>$accessory['category']]) }}" aria-label="{{ $accessory['title'] }}">
                    <img width="480" height="330" loading="lazy" decoding="async" src="{{ asset('images/essentials/'.$accessory['image'].'.webp') }}" alt="">
                </a>
                <div class="essentials-copy"><h3><a href="{{ route('shop',['category'=>$accessory['category']]) }}">{{ $accessory['title'] }}</a></h3>
                <p>{{ $accessory['description'] }}</p></div>
            </article>
        @endforeach
    </div>
    <p class="essentials-help">Need the right fitting? <a class="text-link" href="{{ route('contact') }}">Ask us to check compatibility and availability</a>.</p>
</section>
