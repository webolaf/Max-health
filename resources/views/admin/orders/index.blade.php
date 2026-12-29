@extends('layouts.admin')
@section('title', 'Retailer Orders')
@section('content')
<x-page-header title="Retailer Orders" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Orders' => null]">
    <a href="{{ route('admin.orders.export-list', request()->query()) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Export</a>
</x-page-header>

<ul class="nav nav-pills small mb-3 flex-nowrap overflow-auto">
    <li class="nav-item"><a class="nav-link text-nowrap {{ ! request('status') ? 'active' : '' }}" href="{{ route('admin.orders.index', request()->except('status', 'page')) }}">All <span class="badge text-bg-light">{{ $statusCounts->sum() }}</span></a></li>
    @foreach (\App\Models\Order::STATUSES as $k => $label)
        <li class="nav-item"><a class="nav-link text-nowrap {{ request('status') === $k ? 'active' : '' }}" href="{{ route('admin.orders.index', array_merge(request()->except('page'), ['status' => $k])) }}">{{ $label }} <span class="badge text-bg-light">{{ $statusCounts[$k] ?? 0 }}</span></a></li>
    @endforeach
</ul>

<form class="filter-bar row g-2" method="get">
    @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <div class="col-6 col-lg-2"><label class="small-label" for="fOrder">Order no.</label><input type="search" id="fOrder" name="order_number" value="{{ request('order_number') }}" class="form-control form-control-sm" placeholder="MHC/ORD/…"></div>
    <div class="col-6 col-lg-2"><label class="small-label" for="fFrom">From</label><input type="date" id="fFrom" name="from" value="{{ request('from') }}" class="form-control form-control-sm"></div>
    <div class="col-6 col-lg-2"><label class="small-label" for="fTo">To</label><input type="date" id="fTo" name="to" value="{{ request('to') }}" class="form-control form-control-sm"></div>
    <div class="col-6 col-lg-3"><label class="small-label" for="fRet">Retailer</label><select id="fRet" name="retailer" class="form-select form-select-sm"><option value="">All retailers</option>@foreach ($retailers as $r)<option value="{{ $r->id }}" @selected(request('retailer') == $r->id)>{{ $r->store_name }} ({{ $r->retailer_code }})</option>@endforeach</select></div>
    <div class="col-6 col-lg-3"><label class="small-label" for="fComp">Company</label><select id="fComp" name="company" class="form-select form-select-sm"><option value="">All companies</option>@foreach ($companies as $c)<option value="{{ $c->id }}" @selected(request('company') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-6 col-lg-3"><label class="small-label" for="fProd">Product</label><input type="search" id="fProd" name="product" value="{{ request('product') }}" class="form-control form-control-sm" placeholder="Name or SKU"></div>
    <div class="col-6 col-lg-3"><label class="small-label" for="fCity">Area</label><select id="fCity" name="city" class="form-select form-select-sm"><option value="">All areas</option>@foreach ($cities as $c)<option @selected(request('city') === $c)>{{ $c }}</option>@endforeach</select></div>
    <div class="col-12 col-lg-3 d-flex gap-2 align-items-end"><button class="btn btn-primary btn-sm flex-grow-1">Apply filters</button><a href="{{ route('admin.orders.index') }}" class="btn btn-light btn-sm" title="Clear filters"><i class="bi bi-x-lg"></i></a></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Order No.</th><th>Order Date</th><th>Retailer ID</th><th>Medical Store</th><th>Mobile</th><th>Products</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse ($orders as $o)
                <tr>
                    <td><a href="{{ route('admin.orders.show', $o) }}" class="fw-semibold text-nowrap">{{ $o->order_number }}</a>@if ($o->is_modified)<div><span class="badge badge-soft-info">Modified</span></div>@endif</td>
                    <td class="small text-nowrap">{{ fmt_datetime($o->order_date) }}</td>
                    <td class="small">{{ $o->retailer_code }}</td>
                    <td>{{ $o->store_name }}<div class="small text-muted">{{ $o->city }}</div></td>
                    <td class="small"><a href="tel:{{ $o->mobile }}">{{ $o->mobile }}</a></td>
                    <td>{{ $o->total_items }}</td>
                    <td><x-status-badge :status="$o->status" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.orders.show', $o) }}" class="btn btn-sm btn-outline-primary">Open</a>
                        <a href="{{ route('admin.orders.pdf', [$o, 'download' => 1]) }}" class="btn btn-sm btn-outline-secondary" title="Download PDF" aria-label="Download PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty-state icon="bi-receipt" message="No orders match your filters." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
