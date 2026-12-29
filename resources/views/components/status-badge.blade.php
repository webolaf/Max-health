@props(['status'])
@php
    $label = \App\Models\Order::STATUSES[$status] ?? ucfirst(str_replace('_', ' ', $status));
    $color = \App\Models\Order::STATUS_COLORS[$status] ?? 'secondary';
@endphp
<span {{ $attributes->merge(['class' => "badge badge-status badge-soft-{$color}"]) }}>{{ $label }}</span>
