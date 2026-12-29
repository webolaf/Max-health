@extends('layouts.admin')
@section('title', $retailer->store_name)
@section('content')
@php $ls = $retailer->licenseStatus(); $u = $retailer->user; @endphp
<x-page-header :title="$retailer->store_name" :subtitle="$retailer->retailer_code.' · '.$retailer->city"
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Retailers' => route('admin.retailers.index'), $retailer->retailer_code => null]">
    @unless ($retailer->trashed())
        <a href="{{ route('admin.retailers.edit', $retailer) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
        <x-action-form :action="route('admin.retailers.status', $retailer)" method="PATCH"
            :confirm="$u->is_active ? 'Deactivate this retailer? They will be signed out immediately.' : 'Activate this retailer?'"
            :confirm-class="$u->is_active ? 'btn-danger' : 'btn-success'" :btn="'btn-sm '.($u->is_active ? 'btn-outline-danger' : 'btn-outline-success')">
            <i class="bi {{ $u->is_active ? 'bi-person-x' : 'bi-person-check' }} me-1"></i>{{ $u->is_active ? 'Deactivate' : 'Activate' }}
        </x-action-form>
        <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#resetModal"><i class="bi bi-key me-1"></i>Reset password</button>
    @endunless
</x-page-header>

@if ($retailer->trashed())<div class="alert alert-secondary">This retailer is archived. Order history is preserved for reference.</div>@endif

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card mb-3">
            <div class="card-header">Profile</div>
            <div class="card-body">
                <dl class="dl-grid">
                    <dt>Retailer ID</dt><dd>{{ $retailer->retailer_code }}</dd>
                    <dt>Owner</dt><dd>{{ $retailer->owner_name }}</dd>
                    <dt>Contact person</dt><dd>{{ $retailer->contact_person ?: '—' }}</dd>
                    <dt>Mobile</dt><dd><a href="tel:{{ $retailer->mobile }}">{{ $retailer->mobile }}</a>@if ($retailer->alternate_mobile) · <a href="tel:{{ $retailer->alternate_mobile }}">{{ $retailer->alternate_mobile }}</a>@endif</dd>
                    <dt>Email</dt><dd>{{ $retailer->email ?: '—' }}</dd>
                    <dt>GSTIN</dt><dd>{{ $retailer->gst_number ?: '—' }}</dd>
                    <dt>Address</dt><dd>{{ $retailer->fullAddress() }}</dd>
                    <dt>Username</dt><dd>{{ $u->username }}</dd>
                    <dt>Account</dt><dd><x-active-badge :active="$u->is_active" /> @if ($u->must_change_password)<span class="badge badge-soft-warning">Password change pending</span>@endif @if ($u->isLocked())<span class="badge badge-soft-danger">Locked until {{ $u->locked_until->format('h:i A') }}</span>@endif</dd>
                    <dt>Last login</dt><dd>{{ fmt_datetime($u->last_login_at) }} @if ($u->last_login_ip)<span class="text-muted small">({{ $u->last_login_ip }})</span>@endif</dd>
                    <dt>Created</dt><dd>{{ fmt_datetime($retailer->created_at) }}</dd>
                    @if ($retailer->admin_remarks)<dt>Admin remarks</dt><dd class="text-muted">{{ $retailer->admin_remarks }}</dd>@endif
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between">Orders <a class="small fw-normal" href="{{ route('admin.orders.index', ['retailer' => $retailer->id]) }}">Open in order list</a></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Order No.</th><th>Date</th><th>Products</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($orders as $o)
                        <tr><td><a href="{{ route('admin.orders.show', $o) }}" class="fw-semibold">{{ $o->order_number }}</a></td><td>{{ fmt_datetime($o->order_date) }}</td><td>{{ $o->total_items }}</td><td><x-status-badge :status="$o->status" /></td></tr>
                    @empty
                        <tr><td colspan="4"><x-empty-state icon="bi-receipt" message="This retailer has not placed any orders." /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $orders->links() }}</div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">Drug licence
                <span class="badge badge-status {{ ['valid' => 'badge-soft-success', 'expiring' => 'badge-soft-warning', 'unverified' => 'badge-soft-info'][$ls] ?? 'badge-soft-danger' }}">{{ ucfirst($ls) }}</span></div>
            <div class="card-body">
                <dl class="dl-grid" style="grid-template-columns: 120px 1fr;">
                    <dt>Licence 1</dt><dd>{{ $retailer->drug_license_1 ?: '—' }}</dd>
                    <dt>Licence 2</dt><dd>{{ $retailer->drug_license_2 ?: '—' }}</dd>
                    <dt>Expiry</dt><dd>{{ fmt_date($retailer->drug_license_expiry) }}</dd>
                    <dt>Verified</dt><dd>{{ $retailer->license_verified ? 'Yes, '.fmt_date($retailer->license_verified_at).($retailer->verifiedBy ? ' by '.$retailer->verifiedBy->name : '') : 'No' }}</dd>
                </dl>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    @if ($retailer->drug_license_document)<a href="{{ route('admin.retailers.document', [$retailer, 'drug-license']) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-file-earmark-medical me-1"></i>Licence document</a>@endif
                    @if ($retailer->gst_certificate)<a href="{{ route('admin.retailers.document', [$retailer, 'gst-certificate']) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-file-earmark-text me-1"></i>GST certificate</a>@endif
                </div>
                @unless ($retailer->trashed())
                    <form method="POST" action="{{ route('admin.retailers.license', $retailer) }}" class="mt-3">
                        @csrf @method('PATCH')
                        <input type="hidden" name="verified" value="{{ $retailer->license_verified ? 0 : 1 }}">
                        <button class="btn btn-sm w-100 {{ $retailer->license_verified ? 'btn-outline-danger' : 'btn-success' }}">
                            <i class="bi {{ $retailer->license_verified ? 'bi-x-circle' : 'bi-patch-check' }} me-1"></i>{{ $retailer->license_verified ? 'Remove verification' : 'Mark licence as verified' }}
                        </button>
                    </form>
                @endunless
                <p class="small text-muted mt-2 mb-0">Products that require a drug licence can be ordered only when the licence is verified and not expired.</p>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header">Order summary</div>
            <ul class="list-group list-group-flush small">
                @foreach (\App\Models\Order::STATUSES as $key => $label)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ $label }}</span><strong>{{ $stats[$key] ?? 0 }}</strong></li>
                @endforeach
            </ul>
        </div>
        <div class="card mb-3">
            <div class="card-header">Recent login activity</div>
            <ul class="list-group list-group-flush small">
                @forelse ($logins as $l)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ ucfirst(str_replace('_', ' ', $l->event)) }} <span class="text-muted">{{ $l->ip_address }}</span></span><span class="text-muted">{{ fmt_datetime($l->created_at) }}</span></li>
                @empty
                    <li class="list-group-item text-muted">No login activity yet.</li>
                @endforelse
            </ul>
        </div>
        @unless ($retailer->trashed())
            <x-action-form :action="route('admin.retailers.archive', $retailer)" method="DELETE" btn="btn-sm btn-outline-danger w-100"
                confirm="Archive this retailer? The account is deactivated and hidden from lists. Order history is kept." confirm-class="btn-danger" confirm-button="Archive">
                <i class="bi bi-archive me-1"></i>Archive retailer
            </x-action-form>
        @endunless
    </div>
</div>

<div class="modal fade" id="resetModal" tabindex="-1" aria-labelledby="resetModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.retailers.reset-password', $retailer) }}" class="modal-content">
            @csrf
            <div class="modal-header"><h2 class="modal-title fs-5" id="resetModalTitle">Reset password</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <p class="small text-muted">Set a new temporary password for <strong>{{ $u->username }}</strong>. All their sessions are signed out and they must choose a new password at next login.</p>
                <x-password-input name="temporary_password" label="New temporary password" autocomplete="new-password" :generate="true" />
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Reset password</button></div>
        </form>
    </div>
</div>
@endsection
