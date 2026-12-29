@extends('layouts.base')

@section('body')
<main id="main" class="auth-wrap">
    <div class="card auth-card">
        <div class="card-body p-4 p-sm-5">
            <div class="text-center mb-4">
                <img src="{{ $settings->logoUrl() }}" alt="{{ $settings->get('company_name') }}" class="auth-logo mb-2">
            </div>
            @yield('content')
        </div>
        <div class="card-footer bg-transparent text-center small text-muted py-3">
            &copy; {{ date('Y') }} {{ $settings->get('company_name') }} · Authorised users only
        </div>
    </div>
</main>
@endsection
