@extends('layouts.admin')
@section('title', $archived ? 'Archived Products' : 'Products')
@section('content')
<x-page-header :title="$archived ? 'Archived Products' : 'Product Catalogue'" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Products' => $archived ? route('admin.products.index') : null] + ($archived ? ['Archived' => null] : [])">
    @if ($archived)
        <a href="{{ route('admin.products.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left me-1"></i>Active catalogue</a>
    @else
        <a href="{{ route('admin.products.archived') }}" class="btn btn-light btn-sm"><i class="bi bi-archive me-1"></i>Archived</a>
        <a href="{{ route('admin.products.export', request()->query()) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Export</a>
        <a href="{{ route('admin.products.import') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-upload me-1"></i>Import / bulk update</a>
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add product</a>
    @endif
</x-page-header>

<form class="filter-bar row g-2" method="get">
    <div class="col-lg-3"><input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Name, generic, SKU, strength" aria-label="Search products"></div>
    <div class="col-6 col-lg-2"><select name="company" class="form-select form-select-sm" data-autosubmit aria-label="Company"><option value="">All companies</option>@foreach ($companies as $c)<option value="{{ $c->id }}" @selected(request('company') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-6 col-lg-2"><select name="category" class="form-select form-select-sm" data-autosubmit aria-label="Category"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-6 col-lg-2"><select name="availability" class="form-select form-select-sm" data-autosubmit aria-label="Availability"><option value="">Any availability</option>@foreach (\App\Models\Product::AVAILABILITY as $k => $v)<option value="{{ $k }}" @selected(request('availability') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-6 col-lg-1"><select name="status" class="form-select form-select-sm" data-autosubmit aria-label="Status"><option value="">Any</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option><option value="featured" @selected(request('status') === 'featured')>Featured</option><option value="new" @selected(request('status') === 'new')>New arrivals</option></select></div>
    <div class="col-lg-2 d-flex gap-2"><button class="btn btn-primary btn-sm flex-grow-1">Filter</button><a href="{{ $archived ? route('admin.products.archived') : route('admin.products.index') }}" class="btn btn-light btn-sm" title="Clear filters"><i class="bi bi-x-lg"></i></a></div>
</form>

@unless ($archived)
<form method="POST" action="{{ route('admin.products.bulk') }}" data-bulk-form="sel[]" class="d-flex flex-wrap gap-2 align-items-center mb-2"
    data-confirm="Apply this action to the selected products?">
    @csrf
    <span class="small text-muted"><span data-selected-count="sel[]">0</span> selected</span>
    <select name="action" class="form-select form-select-sm w-auto" required aria-label="Bulk action">
        <option value="">Bulk action…</option>
        <optgroup label="Status"><option value="activate">Activate</option><option value="deactivate">Deactivate</option><option value="feature">Mark featured</option><option value="unfeature">Remove featured</option><option value="new_arrival">Mark new arrival</option><option value="not_new_arrival">Remove new arrival</option></optgroup>
        <optgroup label="Availability">@foreach (\App\Models\Product::AVAILABILITY as $k => $v)<option value="{{ $k }}">Set {{ $v }}</option>@endforeach</optgroup>
        <optgroup label="Archive"><option value="archive">Archive</option></optgroup>
    </select>
    <button class="btn btn-sm btn-outline-primary" data-requires-selection="sel[]" disabled>Apply</button>
</form>
@endunless

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr>
                @unless ($archived)<th style="width:36px"><input type="checkbox" class="form-check-input" data-select-all="sel[]" aria-label="Select all"></th>@endunless
                <th>Product</th><th>Company / Category</th><th>Pack · Unit</th><th>Min–Max</th><th>Availability</th><th>Status</th><th class="text-end">Actions</th>
            </tr></thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    @unless ($archived)<td><input type="checkbox" class="form-check-input" name="sel[]" value="{{ $p->id }}" aria-label="Select {{ $p->name }}"></td>@endunless
                    <td><div class="d-flex gap-2 align-items-center"><x-thumb :src="$p->imageUrl()" :alt="$p->name" />
                        <div class="min-w-0"><a href="{{ $archived ? '#' : route('admin.products.show', $p) }}" class="fw-semibold">{{ $p->name }}</a> @if ($p->strength)<span class="small text-muted">{{ $p->strength }}</span>@endif
                        <div class="small text-muted">{{ $p->sku }}@if ($p->generic_name) · {{ \Illuminate\Support\Str::limit($p->generic_name, 40) }}@endif</div></div></div></td>
                    <td class="small">{{ $p->company->name }}<div class="text-muted">{{ $p->category->name }}</div></td>
                    <td class="small">{{ $p->pack_size }}<div class="text-muted">{{ $p->unitLabel() }}</div></td>
                    <td class="small">{{ $p->min_order_qty }}–{{ $p->maxOrderQty() }}</td>
                    <td><x-availability :product="$p" />@if ($p->track_quantity)<div class="small text-muted">Qty {{ $p->available_quantity }}</div>@endif</td>
                    <td><x-active-badge :active="$p->is_active" />
                        @if ($p->is_featured)<span class="badge badge-soft-primary">Featured</span>@endif
                        @if ($p->is_new_arrival)<span class="badge badge-soft-success">New</span>@endif</td>
                    <td class="text-end text-nowrap">
                        @if ($archived)
                            <x-action-form :action="route('admin.products.restore', $p->id)" method="PATCH" btn="btn-sm btn-outline-success"><i class="bi bi-arrow-counterclockwise me-1"></i>Restore</x-action-form>
                        @else
                            <a href="{{ route('admin.products.edit', $p) }}" class="btn btn-sm btn-outline-secondary" title="Edit" aria-label="Edit"><i class="bi bi-pencil"></i></a>
                            <x-action-form :action="route('admin.products.duplicate', $p)" title="Duplicate"><i class="bi bi-copy"></i></x-action-form>
                            <x-action-form :action="route('admin.products.status', $p)" method="PATCH" :title="$p->is_active ? 'Deactivate' : 'Activate'" :btn="'btn-sm '.($p->is_active ? 'btn-outline-warning' : 'btn-outline-success')"><i class="bi bi-power"></i></x-action-form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty-state icon="bi-capsule" :message="$archived ? 'No archived products.' : 'No products match your filters.'" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
    <div class="small text-muted">Showing {{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }} of {{ $products->total() }}</div>
    {{ $products->links() }}
</div>
@endsection
