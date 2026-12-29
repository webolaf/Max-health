@extends('layouts.auth')
@section('title', 'Verification')
@section('content')
<h1 class="h5 fw-bold text-center"><i class="bi bi-shield-lock text-primary me-1"></i>Two-step verification</h1>
<p class="small text-muted text-center">Enter the 6-digit code from your authenticator app.</p>
<form method="POST" action="{{ route('admin.2fa.verify') }}">
    @csrf
    <input type="text" name="code" id="code" aria-label="Authentication code" class="form-control form-control-lg text-center @error('code') is-invalid @enderror" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus>
    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <button class="btn btn-primary w-100 mt-3">Verify</button>
</form>
<p class="small text-muted text-center mt-3 mb-0">Lost your device? Ask the server administrator to run <code>php artisan app:reset-admin-2fa</code>.</p>
<form method="POST" action="{{ route('admin.logout') }}" class="text-center mt-2">@csrf<button class="btn btn-link btn-sm">Sign out</button></form>
@endsection
