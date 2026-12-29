@php $restricted = $p->requires_drug_license && ! ($canOrderRestricted ?? true); $scheme = $schemeMap[$p->id] ?? null; @endphp
<div class="card product-card {{ $class ?? '' }}">
    <a href="{{ route('retailer.products.show', $p) }}" tabindex="-1" aria-hidden="true"><x-thumb :src="$p->imageUrl()" :alt="$p->name" class="thumb thumb-lg" /></a>
    <div class="body">
        <a href="{{ route('retailer.products.show', $p) }}" class="fw-semibold text-decoration-none text-body text-truncate-2 small">{{ $p->name }} {{ $p->strength }}</a>
        <div class="small text-muted text-truncate">{{ $p->company->name }}</div>
        <div class="small"><strong>{{ $p->pack_size }}</strong> · per {{ $p->order_unit }}</div>
        <div class="d-flex flex-wrap gap-1 align-items-center"><x-availability :product="$p" /><x-scheme-chip :scheme="$scheme" /></div>
        <div><x-price :product="$p" /></div>
        @if ($restricted)<div class="small text-danger"><i class="bi bi-shield-lock"></i> Licence required</div>@endif
        <x-qty-form :product="$p" :restricted="$restricted" />
    </div>
</div>
