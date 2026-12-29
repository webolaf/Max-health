@extends($layout)
@section('title', 'Change Password')
@section('content')
<div class="{{ $layout === 'layouts.retailer' ? 'container-xl' : '' }}">
<div class="row justify-content-center">
    <div class="col-lg-6 col-xl-5">
        <div class="card mt-2">
            <div class="card-body p-4">
                <h1 class="h4 fw-bold mb-1">{{ $forced ? 'Set a new password' : 'Change password' }}</h1>
                @if ($forced)
                    <div class="alert alert-warning small mt-3"><i class="bi bi-shield-exclamation me-1"></i>For your security, replace the temporary password before using the portal.</div>
                @endif
                <form method="POST" action="{{ route(auth()->user()->isSuperAdmin() ? 'admin.password.update' : 'retailer.password.update') }}" class="mt-3">
                    @csrf @method('PUT')
                    <x-password-input name="current_password" label="Current password" />
                    <x-password-input name="password" label="New password" autocomplete="new-password"
                        help="At least 8 characters with upper and lower case letters, a number and a symbol." />
                    <x-password-input name="password_confirmation" label="Confirm new password" autocomplete="new-password" />
                    <button class="btn btn-primary w-100">Update password</button>
                </form>
            </div>
        </div>
    </div>
</div>
</div>
@endsection
