@extends('layouts.owner')
@section('title','Booking '.$booking->reference)
@section('content')
<div class="stack-lg"><a class="text-link" href="{{ route('owner.bookings') }}">Back to bookings</a>
<div class="two"><section class="panel stack"><h2>{{ $booking->service->name }}</h2><x-status :value="$booking->status" />
<p><strong>{{ $booking->name }}</strong><br>{{ $booking->email }} · {{ $booking->phone }}</p>
<p class="whitespace-pre-line">{{ $booking->issue }}</p>
<dl class="dl-rows"><div><dt>Assistance</dt><dd>{{ \App\Models\Booking::MODES[$booking->mode] }}</dd></div>
@if($booking->address)<div><dt>Service address</dt><dd>{{ $booking->address }}</dd></div>@endif
@if($booking->preferred_at)<div><dt>Requested time</dt><dd>{{ $booking->preferred_at->timezone(config('store.timezone'))->format('j M Y H:i') }}</dd></div>@endif
@if($booking->mode === 'onsite')<div><dt>Call-out fee</dt><dd>{{ \App\Support\Money::display($booking->callout_fee,$booking->currency) }}</dd></div>@endif
</dl><div class="actions"><a class="btn btn-outline" href="mailto:{{ $booking->email }}">Email customer</a><a class="btn btn-outline" href="tel:{{ preg_replace('/[^0-9+]/','',$booking->phone) }}">Call customer</a>
@php($chatNumber = preg_replace('/\D/','',$booking->phone))
@php($chatNumber = strlen($chatNumber) === 10 && str_starts_with($chatNumber,'0') ? '27'.substr($chatNumber,1) : $chatNumber)
@if(strlen($chatNumber) >= 11)<a class="btn btn-outline" rel="noopener noreferrer" target="_blank" href="https://wa.me/{{ $chatNumber }}?text={{ rawurlencode('Hi, I am following up on support request '.$booking->reference.'.') }}">WhatsApp customer</a>@endif
@if($booking->attachment)<a class="btn btn-outline" href="{{ route('owner.bookings.photo',$booking) }}">Download request photo</a>@endif
</div></section>
<form method="post" class="panel stack" action="{{ route('owner.bookings.update',$booking) }}">@csrf @method('PATCH')<h2>Appointment and status</h2>
<label class="field">Booking status<select name="status">@foreach([$booking->status,...(\App\Http\Controllers\OwnerOperationsController::BOOKING_TRANSITIONS[$booking->status] ?? [])] as $status)<option value="{{ $status }}" @selected(old('status',$booking->status) === $status)>{{ ucfirst(str_replace('_',' ',$status)) }}</option>@endforeach</select></label>
<x-field label="Confirmed date and time (South Africa)" name="confirmed_at" type="datetime-local" :value="$booking->confirmed_at?->timezone(config('store.timezone'))->format('Y-m-d\TH:i')" />
<x-field label="Agreed extra charges" name="extra_charges" type="number" min="0" step=".01" :value="$booking->extra_charges === null ? '' : \App\Support\Money::decimal($booking->extra_charges)" />
<x-field label="Private note" name="owner_note" type="textarea" :value="$booking->owner_note" /><div><button class="btn btn-primary">Save booking</button></div>
</form></div></div>
@endsection
