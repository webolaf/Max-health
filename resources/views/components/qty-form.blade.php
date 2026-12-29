{{-- Add-to-cart control (AJAX). Server re-validates every rule. --}}
@props(['product', 'restricted' => false, 'size' => 'sm', 'inCart' => null])
@php $orderable = $product->isInStock() && ! $restricted; @endphp
<form class="order-control" data-cart-form data-product-id="{{ $product->id }}" action="{{ route('retailer.cart.add') }}" method="post">
    @csrf
    <input type="hidden" name="product_id" value="{{ $product->id }}">
    <div class="input-group input-group-{{ $size }} qty-group">
        <button class="btn btn-outline-secondary" type="button" data-qty-step="-1" aria-label="Decrease quantity" @disabled(! $orderable)>−</button>
        <input type="number" class="form-control" name="quantity" value="{{ $product->min_order_qty }}" min="{{ $product->min_order_qty }}"
            max="{{ $product->maxOrderQty() }}" inputmode="numeric" aria-label="Quantity of {{ $product->name }} in {{ $product->order_unit }}s" @disabled(! $orderable)>
        <button class="btn btn-outline-secondary" type="button" data-qty-step="1" aria-label="Increase quantity" @disabled(! $orderable)>+</button>
    </div>
    <button type="submit" class="btn btn-{{ $size }} btn-primary text-nowrap" @disabled(! $orderable) aria-label="Add {{ $product->name }} to cart">
        <i class="bi bi-cart-plus"></i><span class="d-none d-xl-inline ms-1">Add</span>
    </button>
</form>
