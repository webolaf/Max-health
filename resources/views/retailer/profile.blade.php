@extends('layouts.retailer')
@section('title', 'My Profile')
@section('content')
<div class="container-xl">
    <x-page-header title="My Profile" :breadcrumbs="['Home' => route('retailer.dashboard'), 'Profile' => null]">
        <a href="{{ route('retailer.password.edit') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-key me-1"></i>Change password</a>
        <form method="POST" action="{{ route('retailer.logout') }}" class="d-inline">@csrf
            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Logout</button>
        </form>
    </x-page-header>
    <div class="row g-3">
        <div class="col-lg-8"><div class="card"><div class="card-body">
            <dl class="dl-grid">
                <dt>Medical store</dt><dd class="fw-semibold">{{ $retailer->store_name }}</dd>
                <dt>Retailer ID</dt><dd>{{ $retailer->retailer_code }}</dd>
                <dt>Owner</dt><dd>{{ $retailer->owner_name }}</dd>
                <dt>Contact person</dt><dd>{{ $retailer->contact_person ?: '—' }}</dd>
                <dt>Mobile</dt><dd>{{ $retailer->mobile }}@if ($retailer->alternate_mobile) / {{ $retailer->alternate_mobile }}@endif</dd>
                <dt>Email</dt><dd>{{ $retailer->email ?: '—' }}</dd>
                <dt>GSTIN</dt><dd>{{ $retailer->gst_number ?: '—' }}</dd>
                <dt>Address</dt><dd>{{ $retailer->fullAddress() }}</dd>
                <dt>Username</dt><dd>{{ $retailer->user->username }}</dd>
                <dt>Orders placed</dt><dd>{{ $orderCount }}</dd>
            </dl>
            <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>To update your store details, please <a href="{{ route('retailer.support') }}">contact Max Health Care</a>.</p>
        </div></div></div>
        <div class="col-lg-4"><div class="card"><div class="card-header">Drug licence</div><div class="card-body small">
            <dl class="dl-grid" style="grid-template-columns: 100px 1fr;">
                <dt>Licence 1</dt><dd>{{ $retailer->drug_license_1 ?: '—' }}</dd>
                <dt>Licence 2</dt><dd>{{ $retailer->drug_license_2 ?: '—' }}</dd>
                <dt>Expiry</dt><dd>{{ fmt_date($retailer->drug_license_expiry) }}</dd>
                <dt>Status</dt><dd><span class="badge badge-status {{ ['valid' => 'badge-soft-success', 'expiring' => 'badge-soft-warning', 'unverified' => 'badge-soft-info'][$licenseStatus] ?? 'badge-soft-danger' }}">{{ ucfirst($licenseStatus) }}</span></dd>
            </dl>
        </div></div></div>
    </div>
</div>
@endsection
