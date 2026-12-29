@extends('layouts.admin')
@section('title', 'Offers & Schemes')
@section('content')
<x-page-header title="Offers & Schemes" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Schemes' => null]">
    <a href="{{ route('admin.schemes.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New scheme</a>
</x-page-header>
<form class="filter-bar row g-2" method="get">
    <div class="col-md-6"><input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search scheme title" aria-label="Search"></div>
    <div class="col-md-3"><select name="state" class="form-select form-select-sm" data-autosubmit aria-label="State"><option value="">All schemes</option><option value="current" @selected(request('state') === 'current')>Running now</option><option value="upcoming" @selected(request('state') === 'upcoming')>Upcoming</option><option value="expired" @selected(request('state') === 'expired')>Expired</option></select></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary btn-sm flex-grow-1">Filter</button><a href="{{ route('admin.schemes.index') }}" class="btn btn-light btn-sm" title="Clear"><i class="bi bi-x-lg"></i></a></div>
</form>
<div class="card"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Scheme</th><th>Applies to</th><th>Offer</th><th>Period</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse ($schemes as $s)
            <tr>
                <td class="fw-semibold">{{ $s->title }}@if ($s->description)<div class="small text-muted fw-normal">{{ \Illuminate\Support\Str::limit($s->description, 70) }}</div>@endif</td>
                <td class="small">@if ($s->product){{ $s->product->name }}<div class="text-muted">{{ $s->company?->name }}</div>@else All products of <strong>{{ $s->company?->name }}</strong>@endif</td>
                <td><x-scheme-chip :scheme="$s" /><div class="small text-muted">Buy {{ $s->min_order_qty }}, get {{ $s->free_qty }} free</div></td>
                <td class="small">{{ $s->starts_at ? fmt_date($s->starts_at) : 'Now' }} – {{ $s->ends_at ? fmt_date($s->ends_at) : 'No end' }}</td>
                <td>@if ($s->isExpired())<span class="badge badge-soft-dark">Expired</span>@else<x-active-badge :active="$s->is_active" />@endif</td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('admin.schemes.edit', $s) }}" class="btn btn-sm btn-outline-secondary" title="Edit" aria-label="Edit"><i class="bi bi-pencil"></i></a>
                    <x-action-form :action="route('admin.schemes.destroy', $s)" method="DELETE" title="Delete" btn="btn-sm btn-outline-danger" confirm="Delete this scheme?" confirm-class="btn-danger" confirm-button="Delete"><i class="bi bi-trash"></i></x-action-form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty-state icon="bi-gift" message="No schemes found." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div></div>
<div class="mt-3">{{ $schemes->links() }}</div>
@endsection
