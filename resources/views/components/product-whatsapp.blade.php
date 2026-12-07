@props(['product', 'compact' => false])
@inject('store', 'App\Support\StoreSettings')
@php($url = $store->whatsapp('Hi, I am interested in '.$product->name.' ('.$product->sku.'). Could you confirm availability and the price in '.$store->get('currency').'?'))
@if($url)
    <a {{ $attributes->class(['btn btn-outline product-whatsapp', 'btn-small' => $compact]) }} href="{{ $url }}" target="_blank" rel="noopener noreferrer"
        aria-label="{{ $compact ? 'WhatsApp about '.$product->name : 'Chat on WhatsApp about '.$product->name }}">
        <x-icon name="message-circle" /> {{ $compact ? 'WhatsApp' : 'Chat on WhatsApp' }}
    </a>
@endif
