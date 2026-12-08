@extends('layouts.owner')
@section('title','Store settings')
@section('content')
<section class="panel stack mb-5" aria-labelledby="launch-heading">
    <h2 id="launch-heading">Launch checklist</h2>
    <dl class="dl-rows">
        @foreach($checks as [$label, $configured, $link])
            <div><dt>@if($link)<a class="text-link" href="{{ $link }}">{{ $label }}</a>@else{{ $label }}@endif</dt><dd><span class="tag {{ $configured ? 'tag-green' : 'tag-warn' }}">{{ $configured ? 'Configured' : 'Needs setup' }}</span></dd></div>
        @endforeach
    </dl>
    <p class="muted">Confirm email delivery and complete a provider payment on the selected hosting account before launch.</p>
</section>
<form class="panel stack" method="post" action="{{ route('owner.settings.update') }}" enctype="multipart/form-data">
@csrf @method('PATCH')
<h2>Business information</h2>
<div class="two">
<x-field label="Business name" name="name" required :value="$settings['name']" />
<x-field label="Business phone" name="phone" type="tel" :value="$settings['phone']" />
<x-field label="Public email address" name="email" type="email" :value="$settings['email']" />
<x-field label="Additional public email address" name="secondary_email" type="email" :value="$settings['secondary_email']" />
<x-field label="Owner notification email" name="owner_email" type="email" :value="$settings['owner_email']" />
<x-field label="WhatsApp number with country code" name="whatsapp" type="tel" placeholder="+27…" :value="$settings['whatsapp']" />
<x-field label="Operating hours" name="hours" :value="$settings['hours']" />
</div>
<x-field label="Business address" name="address" :value="$settings['address']" />
<x-field label="Announcement bar" name="announcement" :value="$settings['announcement']" />
@if($settings['logo'])<img class="max-w-40" src="{{ asset($settings['logo']) }}" alt="Current logo">@endif
<x-field label="Business logo (JPG, PNG, WebP)" name="photo" type="file" accept="image/jpeg,image/png,image/webp" />
<h2>Social media links</h2>
<p class="muted">Enter a profile URL to activate its footer link. Leave it blank to show the platform as coming soon.</p>
<div class="two">
    @foreach(config('storefront.social_profiles') as $network => [$label, $icon])
        <x-field :label="$label.' profile URL'" :name="$network" type="url" placeholder="https://" maxlength="500" :value="$settings[$network]" />
    @endforeach
</div>
<h2>Brand colours</h2>
<div class="two">@foreach(['primary','secondary','accent','promotion'] as $key)<x-field :label="ucfirst($key)" :name="$key" type="color" required :value="$settings[$key]" />@endforeach</div>
<h2>Booking fees</h2>
<x-field label="On-site call-out fee" name="callout_fee" type="number" step=".01" min="0" required :value="\App\Support\Money::decimal((int)$settings['callout_fee'])" />
<x-field label="Call-out fee description and rules" name="callout_terms" type="textarea" required :value="$settings['callout_terms']" />
<h2>Checkout and tax</h2>
<div class="two"><x-field label="Currency code" name="currency" required maxlength="3" :value="$settings['currency']" />
<x-field label="Currency symbol" name="symbol" required :value="$settings['symbol']" />
<x-field label="Tax rate in basis points (1500 = 15%)" name="tax_bps" type="number" min="0" max="10000" required :value="$settings['tax_bps']" /></div>
<x-check label="Allow payment on delivery or collection" name="cod" :checked="$settings['cod'] === '1'" />
<x-check label="Allow bank transfer" name="bank" :checked="$settings['bank'] === '1'" />
<x-field label="Bank transfer instructions" name="bank_instructions" type="textarea" :value="$settings['bank_instructions']" />
<p>Payfast · <strong>{{ $payfast ? (config('store.payments.payfast.sandbox') ? 'Sandbox selected' : 'Live mode selected') : 'Disabled' }}</strong></p>
<p class="muted">Contact form messages go to {{ config('store.contact_recipient') }}. Manage delivery settings and Payfast credentials in the hosting environment.</p>
<div><button class="btn btn-primary">Save settings</button></div>
</form>
@endsection
