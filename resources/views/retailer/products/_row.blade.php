{{-- Compact list row for fast bulk ordering --}}
@php $restricted = $p->requires_drug_license && ! ($canOrderRestricted ?? true); $scheme = $schemeMap[$p->id] ?? null; @endphp
<div class="product-row">
    <a href="{{ route('retailer.products.show', $p) }}" tabindex="-1" aria-hidden="true"><x-thumb :src="$p->imageUrl()" :alt="$p->name" /></a>
    <div class="min-w-0">
        <a href="{{ route('retailer.products.show', $p) }}" class="name d-block text-truncate">{{ $p->name }} @if ($p->strength)<span class="text-muted fw-normal">{{ $p->strength }}</span>@endif</a>
        <div class="meta text-truncate">{{ $p->company->name }} · <strong>{{ $p->pack_size }}</strong> · per {{ $p->order_unit }}@if ($p->min_order_qty > 1) · min {{ $p->min_order_qty }}@endif</div>
        <div class="d-flex flex-wrap gap-2 align-items-center mt-1">
            <x-availability :product="$p" />
            <x-scheme-chip :scheme="$scheme" :text="$p->scheme_details" />
            <x-price :product="$p" />
            @if ($restricted)<span class="small text-danger"><i class="bi bi-shield-lock"></i> Licence required</span>@endif
            <span class="small text-success fw-semibold {{ isset($cartQty[$p->id]) ? '' : 'd-none' }}" data-in-cart="{{ $p->id }}">In cart: {{ $cartQty[$p->id] ?? 0 }}</span>
        </div>
    </div>
    <x-qty-form :product="$p" :restricted="$restricted" />
</div>
