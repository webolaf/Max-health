@extends('layouts.retailer')
@section('title', 'Cart')
@section('content')
@php $s = $summary; $units = collect($s['by_unit'])->map(fn ($q, $u) => $q.' '.ucfirst($u).($q == 1 ? '' : 's'))->implode(', '); @endphp
<div class="container-xl">
    <x-page-header title="Shopping Cart" :breadcrumbs="['Home' => route('retailer.dashboard'), 'Cart' => null]">
        <a href="{{ route('retailer.products.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left me-1"></i>Continue browsing</a>
        @if ($s['product_types'])
            <x-action-form :action="route('retailer.cart.clear')" method="DELETE" btn="btn-sm btn-outline-danger" confirm="Remove all products from your cart?" confirm-class="btn-danger" confirm-button="Clear cart"><i class="bi bi-trash me-1"></i>Clear cart</x-action-form>
        @endif
    </x-page-header>

    @if (! $s['product_types'])
        <div class="card"><x-empty-state icon="bi-cart" message="Your cart is empty."><a href="{{ route('retailer.products.index') }}" class="btn btn-primary btn-sm">Browse products</a> <a href="{{ route('retailer.quick-order') }}" class="btn btn-outline-primary btn-sm">Quick order</a></x-empty-state></div>
    @else
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="alert alert-danger small {{ $s['has_errors'] ? '' : 'd-none' }}" data-cart-error-note><i class="bi bi-exclamation-triangle me-1"></i>Some items cannot be ordered as they are. Adjust or remove them to continue.</div>
                <div class="card overflow-hidden" data-cart-page>
                    @foreach ($s['lines'] as $line)
                        @php $p = $line->product; @endphp
                        <div class="product-row" data-cart-row data-product-id="{{ $p->id }}" data-update-url="{{ route('retailer.cart.update', $p->id) }}">
                            <x-thumb :src="$p->imageUrl()" :alt="$p->name" />
                            <div class="min-w-0">
                                <a href="{{ $p->trashed() ? '#' : route('retailer.products.show', $p) }}" class="name d-block text-truncate">{{ $p->name }} <span class="text-muted fw-normal">{{ $p->strength }}</span></a>
                                <div class="meta">{{ $p->company->name }} · <strong>{{ $p->pack_size }}</strong> · per {{ $p->order_unit }} · min {{ $p->min_order_qty }}, max {{ $p->maxOrderQty() }}</div>
                                <div class="d-flex flex-wrap gap-2 align-items-center mt-1">
                                    <x-scheme-chip :scheme="$line->scheme" />
                                    <span class="small text-success fw-semibold" data-line-free>{{ $line->free_qty ? '+ '.$line->free_qty.' free' : '' }}</span>
                                    @if ($s['show_prices'])<span class="small">@ {{ inr($line->rate) }} = <strong data-line-amount>{{ $line->amount !== null ? inr($line->amount) : '—' }}</strong></span>@endif
                                </div>
                                <div class="line-error {{ $line->error ? '' : 'd-none' }}" data-line-error role="alert">{{ $line->error }}</div>
                            </div>
                            <div class="order-control">
                                <div class="input-group input-group-sm qty-group">
                                    <button class="btn btn-outline-secondary" type="button" data-qty-step="-1" aria-label="Decrease">−</button>
                                    <input type="number" class="form-control" value="{{ $line->quantity }}" min="{{ $p->min_order_qty }}" max="{{ $p->maxOrderQty() }}" data-cart-qty data-allow-zero="1" inputmode="numeric" aria-label="Quantity of {{ $p->name }}">
                                    <button class="btn btn-outline-secondary" type="button" data-qty-step="1" aria-label="Increase">+</button>
                                </div>
                                <x-action-form :action="route('retailer.cart.remove', $p->id)" method="DELETE" btn="btn-sm btn-outline-danger" title="Remove {{ $p->name }}"><i class="bi bi-trash"></i></x-action-form>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="card mt-3"><div class="card-body">
                    <label for="cartRemarks" class="form-label">Order remarks (optional)</label>
                    <textarea id="cartRemarks" class="form-control" rows="2" maxlength="1000" data-url="{{ route('retailer.cart.remarks') }}" placeholder="Delivery instructions or notes for Max Health Care">{{ $s['cart']->remarks }}</textarea>
                    <div class="form-text">Saved automatically.</div>
                </div></div>
            </div>
            <div class="col-lg-4">
                <div class="card sticky-summary">
                    <div class="card-header">Order summary</div>
                    <div class="card-body small">
                        <div class="d-flex justify-content-between mb-1"><span>Product types</span><strong data-cart-types>{{ $s['product_types'] }}</strong></div>
                        <div class="d-flex justify-content-between gap-2 mb-1"><span>Ordered quantity</span><strong class="text-end" data-cart-units>{{ $units }}</strong></div>
                        @if ($s['free_by_unit'])<div class="d-flex justify-content-between gap-2 mb-1 text-success"><span>Scheme free quantity</span><strong class="text-end">{{ collect($s['free_by_unit'])->map(fn ($q, $u) => $q.' '.ucfirst($u))->implode(', ') }}</strong></div>@endif
                        @if ($s['show_prices'])
                            <hr><div class="d-flex justify-content-between fs-6"><span>Estimated value</span><strong data-cart-total>{{ inr($s['total']) }}</strong></div>
                            <div class="text-muted mt-1">For information only. No payment is collected online.</div>
                        @endif
                        <a href="{{ route('retailer.checkout') }}" class="btn btn-primary w-100 mt-3 {{ $s['has_errors'] ? 'disabled' : '' }}" data-checkout-btn @if ($s['has_errors']) aria-disabled="true" @endif>Review order <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
