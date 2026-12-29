@extends('layouts.retailer')
@section('title', 'Quick Order')
@section('content')
<div class="container-xl">
    <x-page-header title="Quick Order" subtitle="Type a product name or code, enter the quantity and press Enter. Repeat for each product." :breadcrumbs="['Home' => route('retailer.dashboard'), 'Quick Order' => null]" />
    <div class="row g-3" data-quick-order data-search-url="{{ route('retailer.products.search') }}" data-add-url="{{ route('retailer.cart.add') }}">
        <div class="col-lg-8">
            <div class="search-xl mb-2"><div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-lightning-charge text-primary"></i></span>
                <input type="search" id="quickSearch" class="form-control" placeholder="e.g. paracetamol, MEN-PARA-500, cetirizine 10 mg" autocomplete="off" autofocus aria-label="Find product">
            </div></div>
            <div class="card overflow-hidden" id="quickResults" aria-live="polite"></div>
        </div>
        <div class="col-lg-4">
            <div class="card sticky-summary">
                <div class="card-header"><i class="bi bi-cart3 me-1"></i>Cart summary</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between"><span>Products</span><strong data-cart-types>{{ $cartSummary['product_types'] }}</strong></div>
                    <div class="d-flex justify-content-between gap-2"><span>Quantities</span><strong class="text-end" data-cart-units>{{ collect($cartSummary['by_unit'])->map(fn ($q, $u) => $q.' '.ucfirst($u).($q == 1 ? '' : 's'))->implode(', ') ?: '—' }}</strong></div>
                    <a href="{{ route('retailer.cart.index') }}" class="btn btn-primary w-100 mt-3">Review cart</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
