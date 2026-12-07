@extends('layouts.store')
@section('title','Booking '.$booking->reference)
@section('content')
<div class="wrap page-content"><header class="page-head"><span class="eyebrow">Booking {{ $booking->reference }}</span><h1>Support request</h1></header>
<section class="panel stack"><div class="actions"><h2>{{ $booking->service->name }}</h2><x-status :value="$booking->status" /></div>
<dl class="dl-rows"><div><dt>Assistance</dt><dd>{{ $booking->mode === 'onsite' ? 'On-site visit' : 'Remote assistance' }}</dd></div>
@if($booking->preferred_at)<div><dt>Requested time</dt><dd>{{ $booking->preferred_at->timezone(config('store.timezone'))->format('j M Y, H:i') }}</dd></div>@endif
@if($booking->confirmed_at)<div><dt>Confirmed time</dt><dd>{{ $booking->confirmed_at->timezone(config('store.timezone'))->format('j M Y, H:i') }}</dd></div>@endif
@if($booking->mode === 'onsite')<div><dt>Call-out fee</dt><dd>{{ \App\Support\Money::display($booking->callout_fee,$booking->currency) }}</dd></div>@endif
@if($booking->extra_charges !== null)<div><dt>Additional charges recorded</dt><dd>{{ \App\Support\Money::display($booking->extra_charges,$booking->currency) }}</dd></div>@endif
</dl><p class="muted">Keep this link to check your booking status.</p></section></div>
@endsection
