<div class="notice-space" aria-live="polite">@if(session('status'))<div class="alert toast" role="status">{{ session('status') === 'verification-link-sent' ? 'Verification email sent.' : session('status') }}</div>@endif
@if($errors->any())<div class="alert alert-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif</div>
