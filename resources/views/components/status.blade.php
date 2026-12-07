@props(['value'])
<span class="tag @if(in_array($value,['successful','delivered','completed','confirmed','payment_confirmed','active'])) tag-green @elseif(in_array($value,['pending','pending_payment','requested'])) tag-warn @elseif(in_array($value,['cancelled','failed','out_of_stock'])) tag-red @endif">{{ ucfirst(str_replace('_',' ',$value)) }}</span>
