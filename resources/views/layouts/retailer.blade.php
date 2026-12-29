@extends('layouts.base')

@section('body')
@php
    $r = auth()->user()->retailer;
    $links = [
        ['Home', 'bi-house', 'retailer.dashboard', 'retailer.dashboard'],
        ['Companies', 'bi-building', 'retailer.companies', 'retailer.companies'],
        ['Categories', 'bi-grid', 'retailer.categories', 'retailer.categories'],
        ['All Products', 'bi-capsule', 'retailer.products.index', 'retailer.products.*'],
        ['Offers', 'bi-gift', 'retailer.offers', 'retailer.offers'],
        ['Quick Order', 'bi-lightning-charge', 'retailer.quick-order', 'retailer.quick-order'],
        ['My Orders', 'bi-receipt', 'retailer.orders.index', 'retailer.orders.*'],
        ['My Profile', 'bi-person', 'retailer.profile', 'retailer.profile'],
    ];
@endphp
<header class="retailer-header">
    <div class="container-xl d-flex align-items-center gap-2 py-2">
        <a href="{{ route('retailer.dashboard') }}" class="brand me-2"><img src="{{ $settings->logoUrl() }}" alt="{{ $settings->get('company_name') }} home"></a>
        <form action="{{ route('retailer.products.index') }}" method="get" class="flex-grow-1 d-none d-md-block position-relative" role="search" style="max-width: 520px;">
            <div class="input-group">
                <input type="search" name="q" id="headerSearch" class="form-control" placeholder="Search product, generic name or code…" value="{{ request('q') }}"
                    data-live-search="{{ route('retailer.products.search') }}" autocomplete="off" aria-label="Search products">
                <button class="btn btn-primary" type="submit" aria-label="Search"><i class="bi bi-search"></i></button>
            </div>
        </form>
        <div class="ms-auto d-flex align-items-center gap-1">
            <div class="dropdown">
                <button class="btn btn-light position-relative" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                    <i class="bi bi-bell fs-5"></i>
                    @if (($unreadNotifications ?? 0) > 0)
                        <span class="icon-badge badge rounded-pill text-bg-danger">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}<span class="visually-hidden"> unread notifications</span></span>
                    @endif
                </button>
                @include('notifications._dropdown', ['prefix' => 'retailer'])
            </div>
            <a href="{{ route('retailer.cart.index') }}" class="btn btn-light position-relative d-none d-lg-inline-block" aria-label="Cart">
                <i class="bi bi-cart3 fs-5"></i>
                <span class="icon-badge badge rounded-pill text-bg-danger {{ ($cartCount ?? 0) ? '' : 'd-none' }}" data-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
            <div class="dropdown d-none d-lg-block">
                <button class="btn btn-light d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-circle fs-5"></i>
                    <span class="text-start lh-sm"><span class="d-block small fw-semibold text-truncate" style="max-width:180px">{{ $r->store_name }}</span><span class="d-block small text-muted">{{ $r->retailer_code }}</span></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('retailer.profile') }}"><i class="bi bi-person me-2"></i>My profile</a></li>
                    <li><a class="dropdown-item" href="{{ route('retailer.password.edit') }}"><i class="bi bi-key me-2"></i>Change password</a></li>
                    <li><a class="dropdown-item" href="{{ route('retailer.support') }}"><i class="bi bi-headset me-2"></i>Contact support</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><form method="POST" action="{{ route('retailer.logout') }}">@csrf<button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button></form></li>
                </ul>
            </div>
            <form method="POST" action="{{ route('retailer.logout') }}" class="d-lg-none">@csrf
                <button class="btn btn-light text-danger" aria-label="Logout" title="Logout"><i class="bi bi-box-arrow-right fs-5"></i></button>
            </form>
        </div>
    </div>
    <nav class="retailer-subnav d-none d-lg-block" aria-label="Main navigation">
        <div class="container-xl d-flex">
            @foreach ($links as $l)
                <a href="{{ route($l[2]) }}" class="nav-link {{ request()->routeIs($l[3]) ? 'active' : '' }}" @if (request()->routeIs($l[3])) aria-current="page" @endif><i class="bi {{ $l[1] }} me-1"></i>{{ $l[0] }}</a>
            @endforeach
            <form method="POST" action="{{ route('retailer.logout') }}" class="ms-auto">@csrf
                <button class="nav-link btn btn-link text-decoration-none"><i class="bi bi-box-arrow-right me-1"></i>Logout</button>
            </form>
        </div>
    </nav>
    <div class="container-xl d-md-none pb-2">
        <form action="{{ route('retailer.products.index') }}" method="get" class="position-relative" role="search">
            <div class="input-group">
                <input type="search" name="q" id="mobileSearch" class="form-control" placeholder="Search medicines…" value="{{ request('q') }}"
                    data-live-search="{{ route('retailer.products.search') }}" autocomplete="off" aria-label="Search products">
                <button class="btn btn-primary" type="submit" aria-label="Search"><i class="bi bi-search"></i></button>
            </div>
        </form>
    </div>
</header>

<main id="main" class="retailer-content">
    <div class="container-xl"><x-alerts /></div>
    @yield('content')
</main>

@unless (request()->routeIs('retailer.cart.index', 'retailer.checkout'))
    <a href="{{ route('retailer.cart.index') }}" class="cart-bar text-decoration-none {{ ($cartCount ?? 0) ? 'show' : '' }}">
        <span><i class="bi bi-cart3 me-2"></i><strong data-cart-bar-count>{{ $cartCount ?? 0 }}</strong> product(s) in cart</span>
        <span class="fw-semibold">Review <i class="bi bi-chevron-right"></i></span>
    </a>
@endunless

<nav class="bottom-nav" aria-label="Quick navigation">
    <a href="{{ route('retailer.dashboard') }}" class="{{ request()->routeIs('retailer.dashboard') ? 'active' : '' }}"><i class="bi bi-house"></i>Home</a>
    <a href="{{ route('retailer.products.index') }}" class="{{ request()->routeIs('retailer.products.*', 'retailer.companies', 'retailer.categories', 'retailer.offers', 'retailer.quick-order') ? 'active' : '' }}"><i class="bi bi-capsule"></i>Products</a>
    <a href="{{ route('retailer.cart.index') }}" class="{{ request()->routeIs('retailer.cart.*', 'retailer.checkout') ? 'active' : '' }}"><i class="bi bi-cart3"></i>Cart
        <span class="badge rounded-pill text-bg-danger {{ ($cartCount ?? 0) ? '' : 'd-none' }}" data-cart-count>{{ $cartCount ?? 0 }}</span></a>
    <a href="{{ route('retailer.orders.index') }}" class="{{ request()->routeIs('retailer.orders.*') ? 'active' : '' }}"><i class="bi bi-receipt"></i>Orders</a>
    <a href="{{ route('retailer.profile') }}" class="{{ request()->routeIs('retailer.profile', 'retailer.password.*', 'retailer.support', 'retailer.notifications.*') ? 'active' : '' }}"><i class="bi bi-person"></i>Profile</a>
</nav>
@endsection
