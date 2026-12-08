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
    <aside class="access-brand">
        <x-logo />
        <div class="access-intro">
            <span class="access-icon"><x-icon name="layout-grid" /></span>
            <h2>Store management</h2>
            <p>Manage your catalog, inventory and orders from one dashboard.</p>
            <img src="{{ asset('images/technology-hero.webp') }}" alt="" width="700" height="390">
        </div>
        <a class="access-back" href="{{ route('home') }}"><x-icon name="arrow-left" /> Back to storefront</a>
    </aside>
    <div class="access-content">
        <div class="access-form stack">
            <h1>Admin sign-in</h1>
            <x-notices />
            @if(auth()->check())
                <p class="muted">You’re signed in to a customer account. Sign out to use a staff account.</p>
                <form action="{{ route('logout') }}" method="post">@csrf<button class="btn btn-outline">Sign out</button></form>
            @else
                <p class="muted">Sign in with your staff account to open the dashboard.</p>
                <form class="stack" method="post" action="{{ route('owner.login.store') }}">
                    @csrf
                    <x-field label="Email address" name="email" type="email" autocomplete="username" required />
                    <x-field label="Password" name="password" type="password" required autocomplete="current-password" />
                    <button class="btn btn-primary">Sign in to dashboard</button>
                </form>
                <a class="text-link" href="{{ route('password.request') }}">Forgot your password?</a>
            @endif
        </div>
    </div>
</main>
</body>
</html>
