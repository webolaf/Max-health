@extends('layouts.admin')
@section('title', 'Categories')
@section('content')
<x-page-header title="Product Categories" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Categories' => null]">
    <a href="{{ route('admin.categories.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add category</a>
</x-page-header>
<form class="filter-bar row g-2" method="get">
    <div class="col-md-6"><input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search categories" aria-label="Search categories"></div>
    <div class="col-md-3"><select name="status" class="form-select form-select-sm" data-autosubmit aria-label="Status"><option value="">All statuses</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary btn-sm flex-grow-1">Search</button><a href="{{ route('admin.categories.index') }}" class="btn btn-light btn-sm" title="Clear"><i class="bi bi-x-lg"></i></a></div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th style="width:70px">Order</th><th>Category</th><th>Slug</th><th>Products</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse ($categories as $c)
                <tr>
                    <td class="text-muted">{{ $c->display_order }}</td>
                    <td><div class="d-flex align-items-center gap-2">
                        @if ($c->imageUrl())<img src="{{ $c->imageUrl() }}" alt="" class="thumb" style="width:36px;height:36px">@else<span class="stat-icon tone-primary" style="width:36px;height:36px;font-size:1rem"><i class="bi {{ $c->icon ?: 'bi-capsule' }}"></i></span>@endif
                        <span class="fw-semibold">{{ $c->name }}</span></div></td>
                    <td class="small text-muted">{{ $c->slug }}</td>
                    <td><a href="{{ route('admin.products.index', ['category' => $c->id]) }}">{{ $c->products_count }}</a></td>
                    <td><x-active-badge :active="$c->is_active" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.categories.edit', $c) }}" class="btn btn-sm btn-outline-secondary" title="Edit" aria-label="Edit {{ $c->name }}"><i class="bi bi-pencil"></i></a>
                        <x-action-form :action="route('admin.categories.status', $c)" method="PATCH" :title="$c->is_active ? 'Deactivate' : 'Activate'" :btn="'btn-sm '.($c->is_active ? 'btn-outline-warning' : 'btn-outline-success')"><i class="bi bi-power"></i></x-action-form>
                        <x-action-form :action="route('admin.categories.destroy', $c)" method="DELETE" title="Delete" btn="btn-sm btn-outline-danger"
                            confirm="Delete this category? Categories with products or order history cannot be deleted." confirm-class="btn-danger" confirm-button="Delete"><i class="bi bi-trash"></i></x-action-form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty-state icon="bi-grid" message="No categories found." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $categories->links() }}</div>
@endsection
