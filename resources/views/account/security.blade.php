@extends('layouts.store')
@section('title','Account security')
@section('content')
<div class="wrap auth-screen stack-lg"><section class="panel narrow stack">
<h1 class="text-3xl">Account security</h1><h2>Two-factor authentication</h2>
@if(!$user->two_factor_secret)
    <p>Use an authenticator app to protect your account with a second sign-in step.</p>
    <form method="post" class="stack" action="{{ route('account.security.change','enable') }}">@csrf<x-field label="Current password" name="password" type="password" required autocomplete="current-password" /><button class="btn btn-primary">Set up authenticator</button></form>
@elseif(!$user->two_factor_confirmed_at)
    <p>Scan the QR code in your authenticator app or enter the setup key manually.</p>
    <img class="w-44" src="data:image/svg+xml;base64,{{ base64_encode($user->twoFactorQrCodeSvg()) }}" alt="Authenticator setup QR code">
    <p>Setup key <code>{{ decrypt($user->two_factor_secret) }}</code></p>
    <form method="post" class="stack" action="{{ route('account.security.change','confirm') }}">@csrf<x-field label="Current password" name="password" type="password" required autocomplete="current-password" /><x-field label="Six-digit authenticator code" name="code" required inputmode="numeric" autocomplete="one-time-code" /><button class="btn btn-primary">Confirm authenticator</button></form>
@else
    <span class="tag tag-green">Authenticator enabled</span><p>Save your recovery codes somewhere private. Each can be used once.</p>
    <details><summary class="font-semibold cursor-pointer">Show recovery codes</summary><ul class="mt-3 font-mono">@foreach($user->recoveryCodes() as $code)<li>{{ $code }}</li>@endforeach</ul></details>
    <form method="post" class="stack" action="{{ route('account.security.change','recovery') }}" data-confirm="Replace all existing recovery codes?">@csrf<x-field label="Current password" name="password" type="password" required autocomplete="current-password" /><button class="btn btn-outline">Replace recovery codes</button></form>
@endif
@if($user->two_factor_secret)<form method="post" class="stack border-t border-border pt-4" action="{{ route('account.security.change','disable') }}" data-confirm="Disable your authenticator?">@csrf<x-field label="Current password" name="password" type="password" required autocomplete="current-password" /><button class="btn btn-outline">Disable authenticator</button></form>@endif
<a class="text-link" href="{{ route('account') }}">Back to account</a>
@if($user->roles()->exists() && $user->two_factor_confirmed_at)<a class="btn btn-primary" href="{{ route('owner.dashboard') }}">Open owner dashboard</a>@endif
</section></div>
@endsection
