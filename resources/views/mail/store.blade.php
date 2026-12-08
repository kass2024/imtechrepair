<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>{{ $heading }}</title></head>
<body style="background:#F8FAFC;color:#1E293B;font-family:Arial,sans-serif;padding:24px">
<main style="background:white;max-width:560px;margin:auto;padding:24px;border:1px solid #E2E8F0;border-radius:12px">
    <p style="color:#2563EB;font-weight:bold">{{ $brand }}</p><h1 style="color:#0F172A;font-size:24px">{{ $heading }}</h1>
    <p style="line-height:1.6">{!! nl2br(e($copy)) !!}</p>
    @if($url)<p><a style="color:#2563EB" href="{{ $url }}">View details</a></p>@endif
</main></body></html>
