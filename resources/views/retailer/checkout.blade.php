@extends('layouts.retailer')
@section('title', 'Review Order')
@section('content')
@php $s = $summary; @endphp
<div class="container-xl">
    <x-page-header title="Review & Submit Order" :breadcrumbs="['Home' => route('retailer.dashboard'), 'Cart' => route('retailer.cart.index'), 'Review' => null]" />
    @if ($s['has_errors'])
        <div class="alert alert-danger">Some items in your cart can't be ordered. <a href="{{ route('retailer.cart.index') }}">Return to the cart</a> to fix them.</div>
    @endif
    <form method="POST" action="{{ route('retailer.orders.store') }}">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ $token }}">
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-header">Products ({{ $s['product_types'] }})</div>
                    <div class="table-responsive"><table class="table align-middle mb-0">
                        <thead><tr><th>#</th><th>Product</th><th>Pack</th><th class="text-end">Qty</th><th>Free</th>@if ($s['show_prices'])<th class="text-end">Est. value</th>@endif</tr></thead>
                        <tbody>
                        @foreach ($s['lines'] as $i => $l)
                            <tr class="{{ $l->error ? 'table-danger' : '' }}">
                                <td class="text-muted">{{ $i + 1 }}</td>
                                <td><span class="fw-semibold">{{ $l->product->name }}</span> <span class="small text-muted">{{ $l->product->strength }}</span><div class="small text-muted">{{ $l->product->company->name }}</div>@if ($l->error)<div class="line-error">{{ $l->error }}</div>@endif</td>
                                <td class="small">{{ $l->product->pack_size }}</td>
                                <td class="text-end fw-semibold text-nowrap">{{ $l->quantity }} {{ ucfirst($l->product->order_unit) }}</td>
                                <td class="small text-success">{{ $l->free_qty ? '+'.$l->free_qty : '' }}</td>
                                @if ($s['show_prices'])<td class="text-end small">{{ $l->amount !== null ? inr($l->amount) : '—' }}</td>@endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                </div>
                <div class="card mb-3"><div class="card-body">
                    <x-input name="delivery_address" type="textarea" label="Delivery address" :value="$retailer->fullAddress()" required rows="3" help="Pre-filled from your profile. Edit for this order if needed." />
                    <x-input name="remarks" type="textarea" label="Order remarks" :value="$s['cart']->remarks" rows="2" maxlength="1000" />
                </div></div>
            </div>
            <div class="col-lg-4">
                <div class="card sticky-summary"><div class="card-body small">
                    <div class="fw-semibold fs-6 mb-2">{{ $retailer->store_name }}</div>
                    <div class="text-muted mb-3">{{ $retailer->retailer_code }} · {{ $retailer->mobile }}</div>
                    <div class="d-flex justify-content-between"><span>Product types</span><strong>{{ $s['product_types'] }}</strong></div>
                    <div class="d-flex justify-content-between gap-2"><span>Quantities</span><strong class="text-end">{{ collect($s['by_unit'])->map(fn ($q, $u) => $q.' '.ucfirst($u))->implode(', ') }}</strong></div>
                    @if ($s['show_prices'])<div class="d-flex justify-content-between mt-1"><span>Estimated value</span><strong>{{ inr($s['total']) }}</strong></div>@endif
                    <div class="alert alert-light border mt-3 mb-3"><i class="bi bi-info-circle me-1"></i>This is an order request. No payment is taken online. Max Health Care will confirm availability and quantities.</div>
                    <div class="form-check mb-3">
                        <input class="form-check-input @error('confirm') is-invalid @enderror" type="checkbox" name="confirm" value="1" id="confirmOrder" required>
                        <label class="form-check-label" for="confirmOrder">I confirm the products and quantities are correct.</label>
                    </div>
                    <button class="btn btn-success w-100 py-2 fw-semibold" @disabled($s['has_errors'])><i class="bi bi-send-check me-1"></i>Submit order</button>
                    <a href="{{ route('retailer.cart.index') }}" class="btn btn-link w-100 mt-1">Back to cart</a>
                </div></div>
            </div>
        </div>
    </form>
</div>
@endsection
