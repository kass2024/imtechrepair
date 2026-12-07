@inject('store', 'App\Support\StoreSettings')
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title','Dashboard') | {{ $store->get('name') }}</title>
<link rel="icon" href="{{ asset('favicon.png') }}">
@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body style="{{ $store->colors() }}">
<a class="btn btn-primary skip" href="#owner-main">Skip to content</a>
<div class="owner-shell"><aside class="owner-sidebar"><x-logo />
<nav class="owner-menu" aria-label="Owner workspace">
@foreach([
 ['dashboard','owner.dashboard',null,'Dashboard','chart-no-axes-column'],
 ['orders','owner.orders',null,'Orders','shopping-bag'],
 ['bookings','owner.bookings',null,'Bookings','calendar-days'],
 ['messages','owner.messages',null,'Messages','inbox'],
 ['products','owner.products',null,'Products','package'],
 ['products','owner.resource','categories','Categories','layout-grid'],
 ['products','owner.resource','brands','Brands','tag'],
 ['inventory','owner.inventory',null,'Inventory','boxes'],
 ['shipping','owner.resource','shipping','Delivery & collection','truck'],
 ['customers','owner.customers',null,'Customers','users'],
 ['content','owner.resource','services','Support services','wrench'],
 ['content','owner.resource','banners','Homepage banners','image'],
 ['content','owner.resource','pages','Pages & policies','file-text'],
 ['content','owner.reviews',null,'Reviews','message-circle'],
 ['promotions','owner.resource','coupons','Discount codes','tag'],
 ['promotions','owner.subscribers',null,'Newsletter','mail'],
 ['users','owner.users',null,'Users & roles','lock-keyhole'],
 ['audit','owner.audit',null,'Audit log','clipboard-list'],
 ['settings','owner.settings',null,'Settings','settings'],
] as [$gate,$route,$parameter,$label,$icon])
    @can($gate)<a href="{{ route($route,$parameter ? [$parameter] : []) }}"
        @if(request()->routeIs($route) && ($parameter === null || request()->route('resource') === $parameter)) aria-current="page" @endif><x-icon :name="$icon" /> {{ $label }}</a>@endcan
@endforeach
</nav></aside>
<main class="owner-main" id="owner-main"><div class="owner-top"><div><span class="eyebrow">Store management</span><h1 class="text-3xl">@yield('title','Dashboard')</h1></div>
<div class="actions"><a class="btn btn-outline btn-small" href="{{ route('home') }}">View store</a><a class="btn btn-outline btn-small" href="{{ route('account') }}">Account</a></div></div>
<x-notices />
@yield('content')
</main></div></body></html>
