@extends('layouts.store')
@section('title','Page not found')
@section('content')
<div class="wrap page-content"><div class="page-head"><h1>Page not found</h1><p class="lead">The page may have moved or the link may be out of date.</p></div>
<div class="actions"><a class="btn btn-primary" href="{{ route('home') }}">Go to homepage</a><a class="btn btn-outline" href="{{ route('shop') }}">Browse products</a></div></div>
@endsection
