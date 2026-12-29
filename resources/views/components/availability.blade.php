@props(['product'])
<span class="avail avail-{{ $product->availability }}">{{ $product->availabilityLabel() }}</span>
