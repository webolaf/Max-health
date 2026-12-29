@extends('layouts.admin')
@section('title', 'Retailers')
@section('content')
<x-page-header title="Retailers / Medical Stores" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Retailers' => null]">
    <a href="{{ route('admin.retailers.export', request()->query()) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Export</a>
    <a href="{{ route('admin.retailers.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i>Create retailer</a>
</x-page-header>

<form class="filter-bar row g-2 align-items-end" method="get">
    <div class="col-md-4"><input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Store, ID, owner, mobile or username" aria-label="Search retailers"></div>
    <div class="col-6 col-md-2"><select name="city" class="form-select form-select-sm" data-autosubmit aria-label="Area"><option value="">All areas</option>@foreach ($cities as $c)<option @selected(request('city') === $c)>{{ $c }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><select name="status" class="form-select form-select-sm" data-autosubmit aria-label="Status"><option value="">All statuses</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select></div>
    <div class="col-6 col-md-2"><select name="license" class="form-select form-select-sm" data-autosubmit aria-label="Licence"><option value="">Any licence</option><option value="unverified" @selected(request('license') === 'unverified')>Unverified</option><option value="expiring" @selected(request('license') === 'expiring')>Expiring soon</option><option value="expired" @selected(request('license') === 'expired')>Expired / missing</option></select></div>
    <div class="col-6 col-md-2 d-flex gap-2">
        <button class="btn btn-primary btn-sm flex-grow-1">Filter</button>
        <a href="{{ route('admin.retailers.index') }}" class="btn btn-light btn-sm" title="Clear filters"><i class="bi bi-x-lg"></i></a>
    </div>
    <div class="col-12"><div class="form-check form-check-inline small"><input class="form-check-input" type="checkbox" name="archived" value="1" id="arch" data-autosubmit @checked(request('archived') === '1')><label class="form-check-label" for="arch">Show archived retailers</label></div></div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Retailer</th><th>Owner / Mobile</th><th>Area</th><th>Drug licence</th><th>Orders</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse ($retailers as $r)
                @php $ls = $r->licenseStatus(); @endphp
                <tr>
                    <td><a href="{{ route('admin.retailers.show', $r) }}" class="fw-semibold">{{ $r->store_name }}</a><div class="small text-muted">{{ $r->retailer_code }} · {{ $r->user->username }}</div></td>
                    <td class="small">{{ $r->owner_name }}<div class="text-muted">{{ $r->mobile }}</div></td>
                    <td class="small">{{ $r->city }}@if ($r->district)<div class="text-muted">{{ $r->district }}</div>@endif</td>
                    <td class="small">
                        <span class="badge badge-status {{ ['valid' => 'badge-soft-success', 'expiring' => 'badge-soft-warning', 'unverified' => 'badge-soft-info'][$ls] ?? 'badge-soft-danger' }}">{{ ucfirst($ls) }}</span>
                        <div class="text-muted">{{ fmt_date($r->drug_license_expiry) }}</div>
                    </td>
                    <td>{{ $r->orders_count }}</td>
                    <td>@if ($r->trashed())<span class="badge badge-soft-dark">Archived</span>@else<x-active-badge :active="$r->user->is_active" />@endif</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.retailers.show', $r) }}" class="btn btn-sm btn-outline-secondary" title="View" aria-label="View"><i class="bi bi-eye"></i></a>
                        @unless ($r->trashed())
                            <a href="{{ route('admin.retailers.edit', $r) }}" class="btn btn-sm btn-outline-secondary" title="Edit" aria-label="Edit"><i class="bi bi-pencil"></i></a>
                            <x-action-form :action="route('admin.retailers.status', $r)" method="PATCH" :title="$r->user->is_active ? 'Deactivate' : 'Activate'"
                                :confirm="$r->user->is_active ? 'Deactivate '.$r->store_name.'? They will be signed out immediately and cannot log in.' : 'Activate '.$r->store_name.'?'"
                                :confirm-class="$r->user->is_active ? 'btn-danger' : 'btn-success'" :btn="'btn-sm '.($r->user->is_active ? 'btn-outline-danger' : 'btn-outline-success')">
                                <i class="bi {{ $r->user->is_active ? 'bi-person-x' : 'bi-person-check' }}"></i>
                            </x-action-form>
                        @endunless
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty-state icon="bi-shop" message="No retailers match your filters."><a href="{{ route('admin.retailers.create') }}" class="btn btn-primary btn-sm">Create the first retailer</a></x-empty-state></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $retailers->links() }}</div>
@endsection
