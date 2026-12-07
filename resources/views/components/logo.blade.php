@inject('store', 'App\Support\StoreSettings')
<a class="logo" href="{{ route('home') }}" aria-label="{{ $store->get('name') }} homepage">
    @if($store->get('logo'))
        <img class="logo-upload" src="{{ asset($store->get('logo')) }}" alt="{{ $store->get('name') }}">
    @else
        <span class="logo-mark"><x-icon name="cpu" /></span><span>{{ $store->get('name') }}</span>
    @endif
</a>
