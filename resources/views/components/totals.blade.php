@props(['amounts','currency' => null,'estimate' => false])
@php($money = \App\Support\Money::class)
<dl class="dl-rows">
    <div><dt>Subtotal</dt><dd>{{ $money::display($amounts['subtotal'], $currency) }}</dd></div>
    @if($amounts['discount'])<div><dt>Discount</dt><dd>−{{ $money::display($amounts['discount'], $currency) }}</dd></div>@endif
    <div><dt>Delivery</dt><dd>{{ $estimate ? 'Calculated at checkout' : $money::display($amounts['shipping'], $currency) }}</dd></div>
    @if($amounts['tax'])<div><dt>Tax</dt><dd>{{ $money::display($amounts['tax'], $currency) }}</dd></div>@endif
    <div><dt><strong>{{ $estimate ? 'Estimated total' : 'Total' }}</strong></dt><dd class="price">{{ $money::display($amounts['total'], $currency) }}</dd></div>
</dl>
