@extends('layouts.retailer')
@section('title', 'My Orders')
@section('content')
<div class="container-xl">
    <x-page-header title="My Orders" :breadcrumbs="['Home' => route('retailer.dashboard'), 'My Orders' => null]" />
    <form class="filter-bar row g-2" method="get">
        <div class="col-md-5"><input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Order number" aria-label="Order number"></div>
        <div class="col-md-4"><select name="status" class="form-select form-select-sm" data-autosubmit aria-label="Status"><option value="">All statuses</option>@foreach (\App\Models\Order::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary btn-sm flex-grow-1">Search</button><a href="{{ route('retailer.orders.index') }}" class="btn btn-light btn-sm" title="Clear"><i class="bi bi-x-lg"></i></a></div>
    </form>
    <div class="card">
        @forelse ($orders as $o)
            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center p-3 border-bottom">
                <div class="min-w-0">
                    <a href="{{ route('retailer.orders.show', $o) }}" class="fw-semibold">{{ $o->order_number }}</a>
                    <div class="small text-muted">{{ fmt_datetime($o->order_date) }} · {{ $o->total_items }} products · {{ (int) $o->requested }} units</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <x-status-badge :status="$o->status" />
                    @if ($o->status === 'awaiting_retailer_confirmation')<a href="{{ route('retailer.orders.show', $o) }}" class="btn btn-sm btn-warning">Review changes</a>@endif
                    <a href="{{ route('retailer.orders.pdf', [$o, 'download' => 1]) }}" class="btn btn-sm btn-outline-secondary" title="Download PDF" aria-label="Download PDF for {{ $o->order_number }}"><i class="bi bi-file-earmark-pdf"></i></a>
                    <x-action-form :action="route('retailer.orders.reorder', $o)" btn="btn-sm btn-outline-primary" title="Reorder"><i class="bi bi-arrow-repeat"></i></x-action-form>
                </div>
            </div>
        @empty
            <x-empty-state icon="bi-receipt" message="No orders found."><a href="{{ route('retailer.products.index') }}" class="btn btn-primary btn-sm">Start ordering</a></x-empty-state>
        @endforelse
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
</div>
@endsection
