@inject('store', 'App\Support\StoreSettings')
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Electronics & IT Support') | {{ $store->get('name') }}</title>
    <meta name="description" content="@yield('description', 'Shop electronics and computer accessories, or book IT support in South Africa.')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', 'Electronics & IT Support') | {{ $store->get('name') }}">
    <meta property="og:description" content="@yield('description', 'Electronics, computer accessories and IT support in South Africa.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="@yield('ogtype', 'website')">
    @yield('head')
    <link rel="icon" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body style="{{ $store->colors() }}">
<a class="btn btn-primary skip" href="#main">Skip to content</a>
@if($store->get('announcement'))
<div class="announce"><div class="wrap"><span><x-icon name="map-pin" /> {{ $store->get('announcement') }}</span>
<a href="{{ route('contact') }}"><x-icon name="headphones" /> Customer support</a></div></div>
@endif
<header class="site-header" x-data="navigation" @keydown.escape.window="close">
    <div class="wrap header-main">
        <x-logo />
        <form class="search" method="get" action="{{ route('shop') }}" data-search="{{ route('suggestions') }}" role="search">
            <x-icon name="search" class="search-icon" />
            <input type="search" name="q" aria-label="Search products" placeholder="Search laptops, accessories and more" maxlength="100" value="{{ request()->routeIs('shop') && is_string(request('q')) ? request('q') : '' }}" autocomplete="off">
            <button class="btn search-submit">Search</button>
            <div class="suggestions" data-suggestions aria-label="Search suggestions" hidden></div>
        </form>
        <div class="header-actions">
            <a class="icon-button header-account" href="{{ auth()->check() ? route('account') : route('login') }}" aria-label="{{ auth()->check() ? 'Account' : 'Sign in' }}"><x-icon name="user-round" /> <span>{{ auth()->check() ? 'Account' : 'Sign in' }}</span></a>
            <a class="icon-button" href="{{ route('wishlist') }}" aria-label="Wishlist"><x-icon name="heart" /></a>
            <a class="icon-button" href="{{ route('cart') }}" aria-label="Cart with {{ $cartCount }} items"><x-icon name="shopping-cart" />@if($cartCount)<span class="count" aria-hidden="true">{{ $cartCount }}</span>@endif</a>
            <button class="icon-button mobile-menu" type="button" aria-label="Navigation" x-bind:aria-expanded="open" aria-controls="store-nav" @click="toggle"><x-icon name="menu" /></button>
        </div>
    </div>
    <div class="nav-line" id="store-nav" x-bind:class="classes">
        <div class="wrap nav-inner">
            <nav class="nav-links" aria-label="Main navigation">
                <a class="category-nav" href="{{ route('home') }}#categories"><x-icon name="layout-grid" /> Categories</a>
                @foreach(['home'=>'Home','shop'=>'Shop','services'=>'IT Services','contact'=>'Contact'] as $name=>$label)
                    <a href="{{ route($name) }}" @if(request()->routeIs($name) && !($name === 'shop' && request()->boolean('deals'))) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
                <a href="{{ route('shop',['deals'=>1]) }}" @if(request()->routeIs('shop') && request()->boolean('deals')) aria-current="page" @endif>Deals</a>
            </nav>
            <a class="nav-book" href="{{ route('bookings.create') }}"><x-icon name="calendar-days" /> Book IT support</a>
        </div>
    </div>
</header>
<div class="wrap"><x-notices /></div>
<main id="main">@yield('content')</main>
<footer class="site-footer">
    <div class="wrap footer-grid">
        <div class="stack"><x-logo /><p>Electronics and practical IT support for work, study and home.</p></div>
        <nav class="stack" aria-label="Store links"><h3>Explore</h3><a href="{{ route('shop') }}">Shop products</a><a href="{{ route('services') }}">IT services</a><a href="{{ route('bookings.create') }}">Book support</a><a href="{{ route('contact') }}">Contact</a><a class="admin-link" href="{{ route('owner.login') }}"><x-icon name="lock-keyhole" /> Admin sign-in</a></nav>
        <nav class="stack" aria-label="Business information"><h3>Information</h3>
        @foreach($footerPages as $page)<a href="{{ route('page',$page->slug) }}">{{ $page->title }}</a>@endforeach
        @if($store->get('email'))<a href="mailto:{{ $store->get('email') }}">{{ $store->get('email') }}</a>@endif
        @if($store->get('hours'))<p>{{ $store->get('hours') }}</p>@endif
        </nav>
        <form class="stack" method="post" action="{{ route('newsletter.subscribe') }}">
            @csrf<h3>Store updates</h3>
            <x-field label="Email address" name="email" type="email" required autocomplete="email" :value="auth()->user()?->email" />
            <label class="check"><input type="checkbox" name="marketing_consent" value="1" required> <span>Send me product news and offers.</span></label>
            <div><button class="btn btn-primary">Subscribe</button></div>
        </form>
    </div>
    <div class="wrap footer-end">© {{ now(config('store.timezone'))->year }} {{ $store->get('name') }} · South Africa · {{ $store->get('currency') }}</div>
</footer>
@php($chat = $store->whatsapp($whatsappMessage ?? 'Hi, I would like help from '.$store->get('name').'.'))
@if(app(\App\Services\StoreChat::class)->enabled())
    <x-store-chat :whatsapp="$chat" />
@elseif($chat)<a class="whatsapp" href="{{ $chat }}" target="_blank" rel="noopener noreferrer" aria-label="Chat with us on WhatsApp"><x-icon name="message-circle" /></a>@endif
</body>
</html>
