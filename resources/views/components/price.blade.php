{{-- Retailer-facing price: wholesale rate, with MRP struck through when higher. Hidden when price visibility is off. --}}
@props(['product'])
@if (show_prices() && ($product->wholesale_rate !== null || $product->mrp !== null))
    <span {{ $attributes->merge(['class' => 'small text-nowrap']) }}>
        @if ($product->wholesale_rate !== null)
            <strong class="text-body">{{ inr($product->wholesale_rate) }}</strong>
            @if ($product->mrp !== null && (float) $product->mrp > (float) $product->wholesale_rate)
                <span class="text-muted ms-1">MRP <s>{{ inr($product->mrp) }}</s></span>
            @endif
        @else
            <span class="text-muted">MRP {{ inr($product->mrp) }}</span>
        @endif
    </span>
@endif
