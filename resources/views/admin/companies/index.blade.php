@extends('layouts.admin')
@section('title', 'Companies')
@section('content')
<x-page-header title="Pharmaceutical Companies" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Companies' => null]">
    <a href="{{ route('admin.companies.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add company</a>
</x-page-header>
<form class="filter-bar row g-2" method="get">
    <div class="col-md-6"><input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search name or code" aria-label="Search companies"></div>
    <div class="col-md-3"><select name="status" class="form-select form-select-sm" data-autosubmit aria-label="Status"><option value="">All statuses</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary btn-sm flex-grow-1">Search</button><a href="{{ route('admin.companies.index') }}" class="btn btn-light btn-sm" title="Clear"><i class="bi bi-x-lg"></i></a></div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th style="width:70px">Order</th><th>Company</th><th>Code</th><th>Products</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse ($companies as $c)
                <tr>
                    <td class="text-muted">{{ $c->display_order }}</td>
                    <td><div class="d-flex align-items-center gap-2"><x-company-logo :company="$c" :size="40" /><span class="fw-semibold">{{ $c->name }}</span></div></td>
                    <td><code>{{ $c->code }}</code></td>
                    <td><a href="{{ route('admin.products.index', ['company' => $c->id]) }}">{{ $c->products_count }} products</a></td>
                    <td><x-active-badge :active="$c->is_active" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.companies.edit', $c) }}" class="btn btn-sm btn-outline-secondary" title="Edit" aria-label="Edit {{ $c->name }}"><i class="bi bi-pencil"></i></a>
                        <x-action-form :action="route('admin.companies.status', $c)" method="PATCH" :title="$c->is_active ? 'Deactivate' : 'Activate'" :btn="'btn-sm '.($c->is_active ? 'btn-outline-warning' : 'btn-outline-success')"
                            :confirm="$c->is_active ? 'Deactivate '.$c->name.'? Its products will be hidden from retailers.' : null"><i class="bi bi-power"></i></x-action-form>
                        <x-action-form :action="route('admin.companies.destroy', $c)" method="DELETE" title="Delete" btn="btn-sm btn-outline-danger"
                            confirm="Delete this company? Companies with products or order history cannot be deleted." confirm-class="btn-danger" confirm-button="Delete"><i class="bi bi-trash"></i></x-action-form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty-state icon="bi-building" message="No companies found." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $companies->links() }}</div>
@endsection
