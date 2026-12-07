@extends('layouts.store')
@section('title',$page->title)
@section('content')
<div class="wrap page-content"><header class="page-head"><div class="crumbs"><a href="{{ route('home') }}">Home</a> / {{ $page->title }}</div><h1>{{ $page->title }}</h1></header>
<section class="panel"><p class="whitespace-pre-line">{{ $page->body }}</p></section></div>
@endsection
