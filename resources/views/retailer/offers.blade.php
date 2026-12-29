@extends('layouts.retailer')
@section('title', 'Offers')
@section('content')
<div class="container-xl">
    <x-page-header title="Offers & Schemes" subtitle="Free quantities are supplied in addition to what you order." :breadcrumbs="['Home' => route('retailer.dashboard'), 'Offers' => null]" />
    <div class="row g-3">
        @forelse ($schemes as $s)
            <div class="col-md-6 col-xl-4">
                <div class="card h-100"><div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between gap-2"><h2 class="h6 fw-bold mb-1">{{ $s->title }}</h2><x-scheme-chip :scheme="$s" /></div>
                    <div class="small text-muted mb-2">{{ $s->product ? $s->product->name.' · '.$s->product->pack_size : 'All '.$s->company?->name.' products' }}</div>
                    <div class="small">Order {{ $s->min_order_qty }}, get <strong>{{ $s->free_qty }} free</strong>.</div>
                    @if ($s->description)<p class="small text-muted mt-2 mb-0">{{ $s->description }}</p>@endif
                    <div class="mt-auto pt-3 d-flex justify-content-between align-items-center">
                        <span class="small text-muted">{{ $s->ends_at ? 'Valid till '.fmt_date($s->ends_at) : 'Until further notice' }}</span>
                        <a href="{{ $s->product ? route('retailer.products.show', $s->product_id) : route('retailer.products.index', ['company' => $s->company_id]) }}" class="btn btn-sm btn-outline-primary">Order now</a>
                    </div>
                </div></div>
            </div>
        @empty
            <div class="col-12"><div class="card"><x-empty-state icon="bi-gift" message="There are no running offers right now. Please check back soon." /></div></div>
        @endforelse
    </div>
</div>
@endsection
