@extends('layouts.admin')
@section('title', 'Dashboard')
@push('scripts')<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>@endpush
@section('content')
<x-page-header title="Dashboard" subtitle="Welcome back, {{ auth()->user()->name }}. Here is today's ordering activity.">
    <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="btn btn-primary btn-sm"><i class="bi bi-hourglass-split me-1"></i>Review pending orders</a>
    <a href="{{ route('admin.retailers.create') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-person-plus me-1"></i>New retailer</a>
</x-page-header>

@if ($companyLicense)
    <div class="alert {{ $companyLicense['days'] < 0 ? 'alert-danger' : 'alert-warning' }} d-flex align-items-center gap-2">
        <i class="bi bi-shield-exclamation fs-5"></i>
        <div>{{ $settings->get('company_short_name') }} drug licence {{ $companyLicense['days'] < 0 ? 'expired' : 'expires' }} on <strong>{{ $companyLicense['date']->format('d M Y') }}</strong>
            @if ($companyLicense['days'] >= 0)({{ $companyLicense['days'] }} days left)@endif.
            <a href="{{ route('admin.settings.edit', ['tab' => 'license']) }}">Update licence details</a></div>
    </div>
@endif
@if ($awaiting)
    <div class="alert alert-info d-flex align-items-center gap-2"><i class="bi bi-hourglass"></i>
        <div>{{ $awaiting }} modified order(s) are awaiting retailer confirmation. <a href="{{ route('admin.orders.index', ['status' => 'awaiting_retailer_confirmation']) }}">View</a></div></div>
@endif

<div class="row g-3 mb-3">
    @foreach ($cards as [$label, $value, $icon, $tone, $url])
        <div class="col-6 col-md-4 col-xl-3 col-xxl-2">
            <a href="{{ $url }}" class="card stat-card">
                <span class="stat-icon tone-{{ $tone }}"><i class="bi {{ $icon }}"></i></span>
                <span class="min-w-0"><span class="value d-block">{{ number_format($value) }}</span><span class="label d-block text-truncate">{{ $label }}</span></span>
            </a>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card h-100"><div class="card-header">Daily Order Statistics <span class="text-muted fw-normal small">· last 30 days</span></div>
            <div class="card-body"><div class="chart-box"><canvas data-chart="{{ json_encode(['type' => 'line', 'labels' => $charts['daily']['labels'], 'data' => $charts['daily']['data'], 'label' => 'Orders']) }}" aria-label="Daily orders chart" role="img"></canvas></div></div></div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100"><div class="card-header">Order Status Distribution</div>
            <div class="card-body"><div class="chart-box"><canvas data-chart="{{ json_encode(['type' => 'doughnut', 'labels' => $charts['status']['labels'], 'data' => $charts['status']['data']]) }}" aria-label="Order status chart" role="img"></canvas></div></div></div>
    </div>
    <div class="col-xl-6">
        <div class="card h-100"><div class="card-header">Monthly Order Statistics <span class="text-muted fw-normal small">· last 12 months</span></div>
            <div class="card-body"><div class="chart-box"><canvas data-chart="{{ json_encode(['labels' => $charts['monthly']['labels'], 'data' => $charts['monthly']['data'], 'label' => 'Orders']) }}" aria-label="Monthly orders chart" role="img"></canvas></div></div></div>
    </div>
    <div class="col-xl-6">
        <div class="card h-100"><div class="card-header">Company-wise Orders <span class="text-muted fw-normal small">· top 10</span></div>
            <div class="card-body"><div class="chart-box"><canvas data-chart="{{ json_encode(['labels' => $charts['company']['labels'], 'data' => $charts['company']['data'], 'label' => 'Orders', 'horizontal' => true, 'color' => '#19A463']) }}" aria-label="Company-wise orders chart" role="img"></canvas></div></div></div>
    </div>
    <div class="col-xl-6">
        <div class="card h-100"><div class="card-header">Retailer-wise Orders <span class="text-muted fw-normal small">· top 10</span></div>
            <div class="card-body"><div class="chart-box"><canvas data-chart="{{ json_encode(['labels' => $charts['retailer']['labels'], 'data' => $charts['retailer']['data'], 'label' => 'Orders', 'horizontal' => true]) }}" aria-label="Retailer-wise orders chart" role="img"></canvas></div></div></div>
    </div>
    <div class="col-xl-6">
        <div class="card h-100"><div class="card-header">Most Ordered Products <span class="text-muted fw-normal small">· by quantity</span></div>
            <div class="card-body"><div class="chart-box"><canvas data-chart="{{ json_encode(['labels' => $charts['products']['labels'], 'data' => $charts['products']['data'], 'label' => 'Quantity', 'horizontal' => true, 'color' => '#E31E24']) }}" aria-label="Most ordered products chart" role="img"></canvas></div></div></div>
    </div>

    <div class="col-xl-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">Recent Orders <a href="{{ route('admin.orders.index') }}" class="small fw-normal">View all</a></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Order</th><th>Retailer</th><th>Items</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($recentOrders as $o)
                        <tr>
                            <td><a href="{{ route('admin.orders.show', $o) }}" class="fw-semibold">{{ $o->order_number }}</a><div class="small text-muted">{{ fmt_datetime($o->order_date) }}</div></td>
                            <td class="small">{{ $o->store_name }}<div class="text-muted">{{ $o->retailer_code }}</div></td>
                            <td>{{ $o->total_items }}</td>
                            <td><x-status-badge :status="$o->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty-state icon="bi-receipt" message="No orders yet." /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card h-100">
            <div class="card-header">Top Retailers</div>
            <ul class="list-group list-group-flush">
                @forelse ($topRetailers as $t)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span class="min-w-0"><a href="{{ route('admin.retailers.show', $t->retailer_id) }}" class="fw-semibold d-block text-truncate">{{ $t->store_name }}</a><span class="small text-muted">{{ $t->retailer_code }} · last {{ fmt_date($t->last_order) }}</span></span>
                        <span class="badge badge-soft-primary">{{ $t->orders_count }} orders</span>
                    </li>
                @empty
                    <li class="list-group-item"><x-empty-state icon="bi-shop" message="No retailer orders yet." /></li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">Recently Added Products <a href="{{ route('admin.products.index', ['sort' => 'newest']) }}" class="small fw-normal">All</a></div>
            <ul class="list-group list-group-flush">
                @forelse ($recentProducts as $p)
                    <li class="list-group-item d-flex gap-2 align-items-center">
                        <x-thumb :src="$p->imageUrl()" :alt="$p->name" />
                        <span class="min-w-0"><a href="{{ route('admin.products.show', $p) }}" class="d-block text-truncate fw-semibold small">{{ $p->name }}</a><span class="small text-muted">{{ $p->company->name }}</span></span>
                    </li>
                @empty
                    <li class="list-group-item"><x-empty-state icon="bi-capsule" message="No products yet." /></li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">Unavailable Products <a href="{{ route('admin.reports.show', 'out-of-stock') }}" class="small fw-normal">Report</a></div>
            <ul class="list-group list-group-flush">
                @forelse ($outOfStock as $p)
                    <li class="list-group-item d-flex justify-content-between gap-2">
                        <span class="min-w-0"><a href="{{ route('admin.stock.index', ['search' => $p->sku]) }}" class="d-block text-truncate small fw-semibold">{{ $p->name }}</a><span class="small text-muted">{{ $p->company->name }}</span></span>
                        <x-availability :product="$p" />
                    </li>
                @empty
                    <li class="list-group-item"><x-empty-state icon="bi-check2-circle" message="All active products are in stock." /></li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">Drug Licence Expiry Alerts <a href="{{ route('admin.reports.show', 'license-expiry') }}" class="small fw-normal">Report</a></div>
            <ul class="list-group list-group-flush">
                @forelse ($licenseAlerts as $r)
                    @php $days = (int) now()->startOfDay()->diffInDays($r->drug_license_expiry, false); @endphp
                    <li class="list-group-item d-flex justify-content-between gap-2">
                        <span class="min-w-0"><a href="{{ route('admin.retailers.show', $r) }}" class="d-block text-truncate small fw-semibold">{{ $r->store_name }}</a><span class="small text-muted">{{ $r->retailer_code }} · {{ fmt_date($r->drug_license_expiry) }}</span></span>
                        <span class="badge {{ $days < 0 ? 'badge-soft-danger' : 'badge-soft-warning' }} align-self-center">{{ $days < 0 ? 'Expired' : $days.' days' }}</span>
                    </li>
                @empty
                    <li class="list-group-item"><x-empty-state icon="bi-shield-check" message="No licences expiring soon." /></li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
