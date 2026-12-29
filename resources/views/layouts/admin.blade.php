@extends('layouts.base')

@section('body')
@php
    $pending = \App\Models\Order::whereIn('status', ['pending'])->count();
    $nav = [
        'Main' => [
            ['Dashboard', 'bi-speedometer2', 'admin.dashboard', 'admin.dashboard'],
            ['Retailer Orders', 'bi-receipt', 'admin.orders.index', 'admin.orders.*', $pending],
        ],
        'Catalogue' => [
            ['Products', 'bi-capsule', 'admin.products.index', 'admin.products.*'],
            ['Stock Availability', 'bi-box-seam', 'admin.stock.index', 'admin.stock.*'],
            ['Companies', 'bi-building', 'admin.companies.index', 'admin.companies.*'],
            ['Categories', 'bi-grid', 'admin.categories.index', 'admin.categories.*'],
            ['Offers & Schemes', 'bi-gift', 'admin.schemes.index', 'admin.schemes.*'],
            ['Banners', 'bi-images', 'admin.banners.index', 'admin.banners.*'],
        ],
        'Accounts' => [
            ['Retailers', 'bi-shop', 'admin.retailers.index', 'admin.retailers.*'],
            ['Announcements', 'bi-megaphone', 'admin.announcements.index', 'admin.announcements.*'],
        ],
        'Insights' => [
            ['Reports', 'bi-bar-chart', 'admin.reports.index', 'admin.reports.*'],
            ['Notifications', 'bi-bell', 'admin.notifications.index', 'admin.notifications.*', $unreadNotifications ?? 0],
        ],
        'System' => [
            ['Settings', 'bi-gear', 'admin.settings.edit', 'admin.settings.*'],
            ['Audit Logs', 'bi-journal-text', 'admin.audit-logs.index', 'admin.audit-logs.*'],
            ['Login Activity', 'bi-person-lines-fill', 'admin.login-logs.index', 'admin.login-logs.*'],
            ['Backups', 'bi-database-down', 'admin.backups.index', 'admin.backups.*'],
        ],
    ];
@endphp
<aside class="admin-sidebar" aria-label="Main navigation">
    <a href="{{ route('admin.dashboard') }}" class="brand">
        <img src="{{ $settings->faviconUrl() }}" alt="">
        <span><strong>{{ $settings->get('company_short_name') }}</strong><small>Super Admin Panel</small></span>
    </a>
    <nav>
        @foreach ($nav as $section => $items)
            <div class="nav-section">{{ $section }}</div>
            @foreach ($items as $item)
                <a href="{{ route($item[2]) }}" class="nav-link {{ request()->routeIs($item[3]) ? 'active' : '' }}" @if (request()->routeIs($item[3])) aria-current="page" @endif>
                    <i class="bi {{ $item[1] }}" aria-hidden="true"></i><span>{{ $item[0] }}</span>
                    @if (! empty($item[4]))<span class="badge rounded-pill text-bg-danger">{{ $item[4] }}</span>@endif
                </a>
            @endforeach
        @endforeach
    </nav>
</aside>
<div class="sidebar-backdrop"></div>

<div class="admin-main">
    <header class="admin-topbar">
        <button class="btn btn-light btn-sm" type="button" data-sidebar-toggle aria-label="Toggle navigation"><i class="bi bi-list fs-5"></i></button>
        <div class="fw-semibold text-truncate d-none d-sm-block">@yield('title', 'Dashboard')</div>
        <div class="ms-auto d-flex align-items-center gap-2">
            <div class="dropdown">
                <button class="btn btn-light btn-sm position-relative" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                    <i class="bi bi-bell fs-5"></i>
                    @if (($unreadNotifications ?? 0) > 0)
                        <span class="icon-badge badge rounded-pill text-bg-danger">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
                    @endif
                </button>
                @include('notifications._dropdown', ['prefix' => 'admin'])
            </div>
            <div class="dropdown">
                <button class="btn btn-light btn-sm d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="rounded-circle bg-primary text-white d-grid" style="width:30px;height:30px;place-items:center;font-size:.8rem">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="d-none d-md-inline small fw-semibold">{{ auth()->user()->name }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><h6 class="dropdown-header">{{ auth()->user()->username }} · Super Admin</h6></li>
                    <li><a class="dropdown-item" href="{{ route('admin.password.edit') }}"><i class="bi bi-key me-2"></i>Change password</a></li>
                    <li><a class="dropdown-item" href="{{ route('admin.2fa.setup') }}"><i class="bi bi-shield-lock me-2"></i>Two-factor authentication</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('admin.logout') }}">@csrf
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>
    <main id="main" class="admin-content">
        <x-alerts />
        @yield('content')
    </main>
    <footer class="px-3 py-2 small text-muted border-top bg-white no-print">
        {{ $settings->get('company_name') }} · Private B2B ordering portal · {{ now()->format('d M Y, h:i A') }} IST
    </footer>
</div>
@endsection
