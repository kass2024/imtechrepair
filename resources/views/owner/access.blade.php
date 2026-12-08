@inject('store', 'App\Support\StoreSettings')
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin sign-in | {{ $store->get('name') }}</title>
    <link rel="icon" href="{{ asset('images/branding/im-tech-repair-icon.png') }}">
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="admin-access" style="{{ $store->colors() }}">
<main class="access-shell">
    <div class="access-brand">
        <img class="access-photo" src="{{ asset('images/technology-hero.webp') }}" alt="" width="700" height="390">
        <x-logo />
        <div class="access-intro">
            <p class="access-store-name">{{ $store->get('name') }}</p>
            <p class="access-workspace">Store admin</p>
            <p>Manage products, orders and repair bookings.</p>
        </div>
    </div>
    <div class="access-content">
        <a class="access-back text-link" href="{{ route('home') }}"><x-icon name="arrow-left" /> Back to storefront</a>
        <div class="access-form">
            <div class="access-form-heading">
                <span class="access-icon"><x-icon name="lock-keyhole" /></span>
                <h1>Admin sign-in</h1>
                @if(auth()->check())
                    <p class="muted">You’re signed in as a customer. Sign out to use your admin account.</p>
                @else
                    <p class="muted">Enter your admin email and password.</p>
                @endif
            </div>
            <x-notices />
            @if(auth()->check())
                <form action="{{ route('logout') }}" method="post">
                    @csrf
                    <button class="btn btn-outline">Sign out</button>
                </form>
            @else
                <form class="access-credentials" method="post" action="{{ route('owner.login.store') }}">
                    @csrf
                    <x-field label="Email address" name="email" type="email" autocomplete="username" required />
                    <div class="field">
                        <label for="owner-password">Password</label>
                        <div class="access-password">
                            <input id="owner-password" name="password" type="password" autocomplete="current-password" required>
                            <button type="button" data-password-toggle aria-controls="owner-password" aria-label="Show password" hidden>
                                <x-icon name="eye" />
                            </button>
                        </div>
                        @error('password')<small class="text-error">{{ $message }}</small>@enderror
                    </div>
                    <button class="btn btn-primary">Sign in to dashboard <x-icon name="arrow-up-right" /></button>
                </form>
                <a class="text-link access-help" href="{{ route('password.request') }}">Forgot your password?</a>
            @endif
        </div>
    </div>
</main>
</body>
</html>
