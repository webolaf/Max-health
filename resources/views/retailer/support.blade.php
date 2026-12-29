@extends('layouts.retailer')
@section('title', 'Contact Support')
@section('content')
<div class="container-xl">
    <x-page-header title="Contact Support" :breadcrumbs="['Home' => route('retailer.dashboard'), 'Support' => null]" />
    <div class="row g-3">
        @if ($settings->get('support_phone'))
            <div class="col-md-4"><a href="tel:{{ $settings->get('support_phone') }}" class="card stat-card"><span class="stat-icon tone-primary"><i class="bi bi-telephone"></i></span><span><span class="d-block fw-semibold">Call us</span><span class="label">{{ $settings->get('support_phone') }}</span></span></a></div>
        @endif
        @if ($settings->get('support_whatsapp'))
            <div class="col-md-4"><a href="https://wa.me/91{{ $settings->get('support_whatsapp') }}" target="_blank" rel="noopener" class="card stat-card"><span class="stat-icon tone-success"><i class="bi bi-whatsapp"></i></span><span><span class="d-block fw-semibold">WhatsApp</span><span class="label">{{ $settings->get('support_whatsapp') }}</span></span></a></div>
        @endif
        @if ($settings->get('support_email'))
            <div class="col-md-4"><a href="mailto:{{ $settings->get('support_email') }}" class="card stat-card"><span class="stat-icon tone-danger"><i class="bi bi-envelope"></i></span><span class="min-w-0"><span class="d-block fw-semibold">Email</span><span class="label text-truncate d-block">{{ $settings->get('support_email') }}</span></span></a></div>
        @endif
    </div>
    <div class="card mt-3"><div class="card-body">
        <h2 class="h6 fw-bold">{{ $settings->get('company_name') }}</h2>
        <div class="small">{{ $settings->get('business_type') }}</div>
        <div class="small text-muted">{{ $settings->get('company_address') }}</div>
        <div class="small mt-2"><i class="bi bi-clock me-1"></i>{{ $settings->get('support_hours') }}</div>
        <div class="small text-muted mt-1">GSTIN {{ $settings->get('company_gstin') }}</div>
    </div></div>
</div>
@endsection
