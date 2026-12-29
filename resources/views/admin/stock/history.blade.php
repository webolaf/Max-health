@extends('layouts.admin')
@section('title', 'Availability History')
@section('content')
<x-page-header title="Availability Change History" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Stock' => route('admin.stock.index'), 'History' => null]" />
<form class="filter-bar row g-2" method="get">
    <div class="col-md-6"><input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Product name or SKU" aria-label="Search"></div>
    <div class="col-md-3"><select name="source" class="form-select form-select-sm" data-autosubmit aria-label="Source"><option value="">All sources</option>@foreach (['manual', 'bulk', 'import', 'order'] as $s)<option value="{{ $s }}" @selected(request('source') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary btn-sm flex-grow-1">Filter</button><a href="{{ route('admin.stock.history') }}" class="btn btn-light btn-sm" title="Clear"><i class="bi bi-x-lg"></i></a></div>
</form>
<div class="card"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th>When</th><th>Product</th><th>Availability</th><th>Quantity</th><th>Source</th><th>By</th></tr></thead>
        <tbody>
        @forelse ($logs as $log)
            <tr>
                <td class="small text-nowrap">{{ fmt_datetime($log->created_at) }}</td>
                <td><span class="fw-semibold">{{ $log->product->name }}</span><div class="small text-muted">{{ $log->product->sku }}</div></td>
                <td class="small">{{ \App\Models\Product::AVAILABILITY[$log->old_availability ?? ''] ?? '—' }} → <strong>{{ \App\Models\Product::AVAILABILITY[$log->new_availability] ?? $log->new_availability }}</strong></td>
                <td class="small">{{ $log->old_quantity ?? '—' }} → {{ $log->new_quantity ?? '—' }}</td>
                <td class="small">{{ ucfirst($log->source) }}@if ($log->remarks)<div class="text-muted">{{ $log->remarks }}</div>@endif</td>
                <td class="small">{{ $log->user?->name ?? 'System' }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty-state icon="bi-clock-history" message="No availability changes recorded." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div></div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
