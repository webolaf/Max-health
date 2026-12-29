@extends('layouts.retailer')
@section('title', $product->name)
@section('content')
<div class="container-xl">
    <x-page-header :title="$product->name.($product->strength ? ' '.$product->strength : '')" :breadcrumbs="['Home' => route('retailer.dashboard'), $product->company->name => route('retailer.products.index', ['company' => $product->company_id]), $product->name => null]" />
    <div class="row g-3">
        <div class="col-md-4 col-lg-3"><div class="card p-2"><x-thumb :src="$product->imageUrl()" :alt="$product->name" class="thumb thumb-lg" /></div></div>
        <div class="col-md-8 col-lg-5">
            <div class="card h-100"><div class="card-body">
                <div class="d-flex flex-wrap gap-2 mb-2"><x-availability :product="$product" /><x-scheme-chip :scheme="$scheme" :text="$product->scheme_details" />@if ($product->is_new_arrival)<span class="badge badge-soft-success">New</span>@endif</div>
                <dl class="dl-grid" style="grid-template-columns: 140px 1fr;">
                    <dt>Company</dt><dd>{{ $product->company->name }}</dd>
                    <dt>Category</dt><dd>{{ $product->category->name }}</dd>
                    @if ($product->generic_name)<dt>Composition</dt><dd>{{ $product->generic_name }}</dd>@endif
                    @if ($product->strength)<dt>Strength</dt><dd>{{ $product->strength }}</dd>@endif
                    <dt>Pack size</dt><dd class="fw-semibold">{{ $product->pack_size }}</dd>
                    <dt>Order unit</dt><dd>{{ $product->unitLabel() }}</dd>
                    <dt>Order quantity</dt><dd>Min {{ $product->min_order_qty }} · Max {{ $product->maxOrderQty() }}</dd>
                    <dt>Product code</dt><dd>{{ $product->sku }}</dd>
                    @if (show_prices())
                        @if ($product->mrp !== null)<dt>MRP</dt><dd>{{ inr($product->mrp) }}</dd>@endif
                        @if ($product->wholesale_rate !== null)<dt>Rate</dt><dd class="fw-semibold">{{ inr($product->wholesale_rate) }}</dd>@endif
                    @endif
                </dl>
                @if ($product->description)<p class="small text-muted mt-3 mb-0">{{ $product->description }}</p>@endif
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="card"><div class="card-body">
                <h2 class="h6 fw-bold">Add to order</h2>
                @if ($scheme)<div class="alert alert-success small py-2"><i class="bi bi-gift me-1"></i><strong>{{ $scheme->title }}</strong>: buy {{ $scheme->min_order_qty }}, get {{ $scheme->free_qty }} free{{ $scheme->ends_at ? ' (till '.fmt_date($scheme->ends_at).')' : '' }}. Free quantity is added separately.</div>@endif
                @if ($restricted)
                    <div class="alert alert-warning small"><i class="bi bi-shield-lock me-1"></i>This product requires a valid, verified drug licence on your account.@if ($product->restriction_note) {{ $product->restriction_note }}.@endif</div>
                @elseif (! $product->isInStock())
                    <div class="alert alert-secondary small">This product is currently <strong>{{ $product->availabilityLabel() }}</strong>.</div>
                @endif
                <x-qty-form :product="$product" :restricted="$restricted" size="lg" />
                <div class="small text-success fw-semibold mt-2 {{ $inCart ? '' : 'd-none' }}" data-in-cart="{{ $product->id }}">In cart: {{ $inCart }}</div>
                <a href="{{ route('retailer.cart.index') }}" class="btn btn-outline-primary w-100 mt-3">Go to cart</a>
            </div></div>
        </div>
    </div>
    @if ($related->isNotEmpty())
        <div class="section-title"><h2>More from {{ $product->company->name }}</h2><a href="{{ route('retailer.products.index', ['company' => $product->company_id]) }}" class="small">View all</a></div>
        <div class="card overflow-hidden">@foreach ($related as $p)@include('retailer.products._row', ['p' => $p, 'schemeMap' => [], 'canOrderRestricted' => auth()->user()->retailer->hasValidLicense()])@endforeach</div>
    @endif
</div>
@endsection
