@inject('store', 'App\Support\StoreSettings')
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>@yield('title','Dashboard') | {{ $store->get('name') }}</title>
<link rel="icon" href="{{ asset('images/branding/im-tech-repair-icon.png') }}">
@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="management" style="{{ $store->colors() }}">
<a class="btn btn-primary skip" href="#owner-main">Skip to content</a>
<div class="owner-shell">
    <aside class="owner-sidebar" x-data="navigation">
        <div class="owner-brand">
            <div class="owner-identity"><x-logo /><span>Store admin</span></div>
            <button type="button" class="btn owner-nav-toggle" aria-controls="owner-nav" x-bind:aria-expanded="open" @click="toggle"><x-icon name="menu" /> Menu</button>
        </div>
        <nav class="owner-menu" id="owner-nav" x-bind:class="classes" aria-label="Owner workspace">
            @foreach([
                'Manage store' => [
                    ['dashboard','owner.dashboard',null,'Dashboard','chart-no-axes-column'],
                    ['products','owner.products',null,'Products','package'],
                    ['inventory','owner.inventory',null,'Inventory','boxes'],
                    ['products','owner.resource','categories','Categories','layout-grid'],
                    ['products','owner.resource','brands','Brands','tag'],
                    ['orders','owner.orders',null,'Orders','shopping-bag'],
                    ['shipping','owner.resource','shipping','Delivery & collection','truck'],
                ],
                'Customers & support' => [
                    ['bookings','owner.bookings',null,'Bookings','calendar-days'],
                    ['messages','owner.messages',null,'Messages','inbox'],
                    ['messages','owner.chats',null,'Shop chats','messages-square'],
                    ['customers','owner.customers',null,'Customers','users'],
                ],
                'Content & settings' => [
                    ['content','owner.resource','services','Support services','wrench'],
                    ['content','owner.resource','banners','Homepage banners','image'],
                    ['content','owner.resource','pages','Pages & policies','file-text'],
                    ['content','owner.reviews',null,'Reviews','message-circle'],
                    ['promotions','owner.resource','coupons','Discount codes','tag'],
                    ['promotions','owner.subscribers',null,'Newsletter','mail'],
                    ['users','owner.users',null,'Users & roles','lock-keyhole'],
                    ['audit','owner.audit',null,'Audit log','clipboard-list'],
                    ['settings','owner.settings',null,'Settings','settings'],
                ],
            ] as $group => $links)
                @if(collect($links)->contains(fn ($link) => auth()->user()->can($link[0])))
                    <div class="owner-menu-group">
                        <p>{{ $group }}</p>
                        @foreach($links as [$gate,$route,$parameter,$label,$icon])
                            @can($gate)
                                @php($current = $parameter === null ? request()->routeIs($route, $route.'.*') : request()->routeIs('owner.resource*') && request()->route('resource') === $parameter)
                                <a href="{{ route($route,$parameter ? [$parameter] : []) }}" @if($current) aria-current="page" @endif><x-icon :name="$icon" /> {{ $label }}</a>
                            @endcan
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>
    </aside>
    <main class="owner-main" id="owner-main">
        <div class="workspace-bar">
            <a class="text-link" href="{{ route('home') }}"><x-icon name="external-link" /> View storefront</a>
            <div class="actions">
                <a class="workspace-account" href="{{ route('account.security') }}"><x-icon name="user-round" /><span>{{ auth()->user()->name }}</span></a>
                <form action="{{ route('logout') }}" method="post">
                    @csrf
                    <button class="btn btn-outline btn-small" aria-label="Sign out" title="Sign out"><x-icon name="log-out" /></button>
                </form>
            </div>
        </div>
        <div class="owner-top">
            <div><h1>@yield('title','Dashboard')</h1>@hasSection('subtitle')<p class="muted">@yield('subtitle')</p>@endif</div>
            <div class="actions">@yield('primary')</div>
        </div>
        <x-notices />
        @yield('content')
    </main>
</div>
</body></html>
