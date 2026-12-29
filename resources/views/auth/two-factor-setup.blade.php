@extends(session('two_factor_passed') ? 'layouts.admin' : 'layouts.auth')
@section('title', 'Two-Factor Authentication')
@section('content')
<div class="{{ session('two_factor_passed') ? 'row justify-content-center' : '' }}">
<div class="{{ session('two_factor_passed') ? 'col-lg-7 col-xl-6' : '' }}">
<div class="{{ session('two_factor_passed') ? 'card' : '' }}"><div class="{{ session('two_factor_passed') ? 'card-body p-4' : '' }}">
    <h1 class="h5 fw-bold"><i class="bi bi-shield-lock text-primary me-1"></i>Two-factor authentication</h1>
    @if ($enabled)
        <div class="alert alert-success small"><i class="bi bi-check-circle me-1"></i>Two-factor authentication is active on your account.</div>
        <p class="small text-muted">To move to a new phone, scan the new code below and confirm it. Your old authenticator stops working once the new one is confirmed.</p>
    @else
        <p class="small text-muted">Scan this QR code with Google Authenticator, Microsoft Authenticator or a similar app, then enter the 6-digit code to finish.</p>
    @endif
    @if (session('warning'))<div class="alert alert-warning small">{{ session('warning') }}</div>@endif
    <div class="text-center qr-box my-3">{!! $qr !!}</div>
    <p class="small text-center">Can't scan? Enter this key manually:<br><code class="user-select-all fs-6">{{ trim(chunk_split($secret, 4, ' ')) }}</code></p>
    <form method="POST" action="{{ route('admin.2fa.confirm') }}" class="mt-3">
        @csrf
        <label for="code" class="form-label">6-digit code</label>
        <input type="text" name="code" id="code" class="form-control form-control-lg text-center @error('code') is-invalid @enderror" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus>
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <button class="btn btn-primary w-100 mt-3">Confirm &amp; activate</button>
    </form>
    @if ($enabled && session('two_factor_passed') && ! $settings->bool('require_admin_2fa'))
        <hr>
        <form method="POST" action="{{ route('admin.2fa.disable') }}" data-confirm="Disable two-factor authentication on your account?" data-confirm-class="btn-danger">
            @csrf
            <x-password-input name="current_password" label="Current password (to disable 2FA)" />
            <button class="btn btn-outline-danger btn-sm">Disable two-factor authentication</button>
        </form>
    @endif
    @unless (session('two_factor_passed'))
        <form method="POST" action="{{ route('admin.logout') }}" class="text-center mt-3">@csrf<button class="btn btn-link btn-sm">Sign out</button></form>
    @endunless
</div></div>
</div></div>
@endsection
