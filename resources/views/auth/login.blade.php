@extends('layouts.auth')
@section('title', $portal === 'admin' ? 'Super Admin Login' : 'Retailer Login')
@section('content')
<div class="text-center mb-4">
    <div class="portal-tag {{ $portal === 'admin' ? 'text-danger' : 'text-primary' }}">
        <i class="bi {{ $portal === 'admin' ? 'bi-shield-lock' : 'bi-shop' }} me-1"></i>{{ $portal === 'admin' ? 'Super Admin' : 'Retailer / Medical Store' }}
    </div>
    <h1 class="h4 fw-bold mt-1 mb-0">Sign in to your account</h1>
</div>

@if ($errors->any())
    <div class="alert alert-danger py-2 small" role="alert"><i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}</div>
@endif
@if (session('success'))
    <div class="alert alert-success py-2 small" role="status">{{ session('success') }}</div>
@endif

<form method="POST" action="{{ route($portal.'.login.attempt') }}" novalidate>
    @csrf
    <div class="mb-3">
        <label for="username" class="form-label">Username</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" name="username" id="username" class="form-control" value="{{ old('username') }}" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="60">
        </div>
    </div>
    <div class="mb-4">
        <label for="password" class="form-label">Password</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" name="password" id="password" class="form-control" required autocomplete="current-password" maxlength="255">
            <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye"></i></button>
        </div>
    </div>
    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Sign in</button>
</form>

<p class="text-center small text-muted mt-4 mb-0">
    @if ($portal === 'retailer')
        Accounts are issued by {{ $settings->get('company_short_name') }}. Forgot your password? Call
        <a href="tel:{{ $settings->get('support_phone') }}">{{ $settings->get('support_phone') }}</a>.
    @else
        Restricted area. All access is logged.
    @endif
</p>
@endsection
