@extends('layouts.store')
@section('title','Newsletter preferences')
@section('content')
<div class="wrap auth-screen"><form class="panel narrow stack" method="post" action="{{ route('newsletter.unsubscribe',$token) }}">@csrf
<h1 class="text-3xl">Newsletter preferences</h1><p>Unsubscribe to stop receiving store news and offers.</p><div><button class="btn btn-primary">Unsubscribe</button></div>
</form></div>
@endsection
