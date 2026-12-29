<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title>@yield('code') · MAX HEALTH CARE</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<main class="auth-wrap">
    <div class="card auth-card text-center"><div class="card-body p-5">
        <img src="{{ asset('images/logo.jpg') }}" alt="MAX HEALTH CARE" class="auth-logo mb-4">
        <div class="display-5 fw-bold text-primary">@yield('code')</div>
        <h1 class="h5 fw-bold mt-2">@yield('heading')</h1>
        <p class="text-muted">@yield('message')</p>
        <a href="{{ url('/') }}" class="btn btn-primary">Go to home</a>
    </div></div>
</main>
</body>
</html>
