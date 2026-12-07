@extends('layouts.owner')
@section('title','Contact message')
@section('content')
<div class="stack-lg"><a class="text-link" href="{{ route('owner.messages') }}">Back to messages</a>
<section class="panel stack"><h2>{{ $inquiry->subject }}</h2><p>{{ $inquiry->name }} · {{ $inquiry->email }}</p>
<p class="whitespace-pre-line">{{ $inquiry->message }}</p>
<div class="actions"><a class="btn btn-primary" href="mailto:{{ $inquiry->email }}?subject={{ rawurlencode('Re: '.$inquiry->subject) }}">Reply by email</a>
<form method="post" action="{{ route('owner.messages.update',$inquiry) }}">@csrf @method('PATCH')
<input type="hidden" name="resolved" value="{{ $inquiry->resolved_at ? 0 : 1 }}"><button class="btn btn-outline">{{ $inquiry->resolved_at ? 'Reopen message' : 'Mark resolved' }}</button></form></div>
</section></div>
@endsection
