@extends('layouts.store')
@php($labels = ['login'=>'Sign in','register'=>'Create account','forgot'=>'Reset your password','reset'=>'Choose a new password','verify'=>'Verify your email','confirm'=>'Confirm your password','challenge'=>'Two-factor verification'])
@section('title',$labels[$screen])
@section('content')
<div class="wrap auth-screen"><section class="panel narrow stack">
<h1 class="text-3xl">{{ $labels[$screen] }}</h1>
@if($screen === 'verify')
    <p>Check your inbox for a verification link.</p>
    <form method="post" action="{{ route('verification.send') }}">@csrf<button class="btn btn-primary">Send another link</button></form>
    <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-outline">Sign out</button></form>
@else
@php($action = match($screen) {'login'=>url('/login'),'register'=>url('/register'),'forgot'=>url('/forgot-password'),'reset'=>url('/reset-password'),'confirm'=>url('/user/confirm-password'),'challenge'=>url('/two-factor-challenge')})
<form class="stack" action="{{ $action }}" method="post">
    @csrf
    @if($screen === 'register')<x-field label="Full name" name="name" required autocomplete="name" />@endif
    @if($screen === 'reset')<input type="hidden" name="token" value="{{ $request->route('token') }}">@endif
    @if(in_array($screen,['login','register','forgot','reset']))<x-field label="Email address" name="email" type="email" required autocomplete="email" :value="$screen === 'reset' ? $request->query('email') : null" />@endif
    @if(in_array($screen,['login','register','reset','confirm']))<x-field label="Password" name="password" type="password" required :autocomplete="in_array($screen,['register','reset']) ? 'new-password' : 'current-password'" />@endif
    @if(in_array($screen,['register','reset']))<x-field label="Confirm password" name="password_confirmation" type="password" required autocomplete="new-password" /><small>Use at least 12 characters.</small>@endif
    @if($screen === 'register')<x-check label="You may use these details to create and manage my account." name="consent" required />@endif
    @if($screen === 'login')<x-check label="Keep me signed in" name="remember" />@endif
    @if($screen === 'challenge')<p>Enter your authenticator code or one recovery code.</p><x-field label="Authenticator code" name="code" inputmode="numeric" autocomplete="one-time-code" /><x-field label="Recovery code" name="recovery_code" />@endif
    <div><button class="btn btn-primary">{{ ['forgot'=>'Email reset link','reset'=>'Save new password','confirm'=>'Confirm password','challenge'=>'Verify code'][$screen] ?? $labels[$screen] }}</button></div>
</form>
@if($screen === 'login')<div class="actions justify-between"><a class="text-link" href="{{ route('register') }}">Create account</a><a class="text-link" href="{{ route('password.request') }}">Forgot password?</a></div>
@elseif($screen === 'register' || $screen === 'forgot')<a class="text-link" href="{{ route('login') }}">Back to sign in</a>@endif
@endif
</section></div>
@endsection
