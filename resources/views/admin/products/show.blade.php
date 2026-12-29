@extends('layouts.admin')
@section('title', $product->name)
@section('content')
<x-page-header :title="$product->name" :subtitle="$product->sku.' · '.$product->company->name"
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Products' => route('admin.products.index'), $product->sku => null]">
    <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
    <x-action-form :action="route('admin.products.duplicate', $product)" btn="btn-sm btn-outline-secondary"><i class="bi bi-copy me-1"></i>Duplicate</x-action-form>
    <x-action-form :action="route('admin.products.destroy', $product)" method="DELETE" btn="btn-sm btn-outline-danger" confirm="Archive this product? It will be hidden from retailers and removed from carts. Order history is kept." confirm-class="btn-danger" confirm-button="Archive"><i class="bi bi-archive me-1"></i>Archive</x-action-form>
</x-page-header>
<div class="row g-3">
    <div class="col-lg-3">
        <div class="card"><div class="card-body text-center">
            <x-thumb :src="$product->imageUrl()" :alt="$product->name" class="thumb thumb-lg" />
            <div class="mt-3"><x-availability :product="$product" /></div>
            <div class="mt-2"><x-active-badge :active="$product->is_active" /> @if ($product->is_featured)<span class="badge badge-soft-primary">Featured</span>@endif @if ($product->is_new_arrival)<span class="badge badge-soft-success">New arrival</span>@endif</div>
        </div></div>
        <div class="card mt-3"><div class="card-body small">
            <div class="d-flex justify-content-between"><span>Orders containing product</span><strong>{{ $orderStats->orders ?? 0 }}</strong></div>
            <div class="d-flex justify-content-between"><span>Total requested qty</span><strong>{{ $orderStats->qty ?? 0 }}</strong></div>
        </div></div>
    </div>
    <div class="col-lg-9">
        <div class="card mb-3"><div class="card-header">Details</div><div class="card-body">
            <dl class="dl-grid">
                <dt>Company</dt><dd>{{ $product->company->name }}</dd>
                <dt>Category</dt><dd>{{ $product->category->name }}</dd>
                <dt>Generic / composition</dt><dd>{{ $product->generic_name ?: '—' }}</dd>
                <dt>Strength</dt><dd>{{ $product->strength ?: '—' }}</dd>
                <dt>Pack size</dt><dd>{{ $product->pack_size }}</dd>
                <dt>Order unit</dt><dd>{{ $product->unitLabel() }}</dd>
                <dt>Order quantity</dt><dd>Min {{ $product->min_order_qty }} · Max {{ $product->maxOrderQty() }}</dd>
                <dt>MRP / Wholesale</dt><dd>{{ inr($product->mrp) }} / {{ inr($product->wholesale_rate) }}</dd>
                <dt>HSN / GST</dt><dd>{{ $product->hsn_code ?: '—' }} / {{ $product->gst_rate !== null ? $product->gst_rate.'%' : '—' }}</dd>
                <dt>Scheme</dt><dd>@if ($scheme)<x-scheme-chip :scheme="$scheme" /> {{ $scheme->title }}@elseif ($product->scheme_details){{ $product->scheme_details }}@else — @endif</dd>
                <dt>Restriction</dt><dd>{{ $product->requires_drug_license ? 'Requires verified drug licence' : 'No licence required' }}@if ($product->restriction_note) · {{ $product->restriction_note }}@endif</dd>
                <dt>Stock quantity</dt><dd>{{ $product->track_quantity ? $product->available_quantity.' '.$product->order_unit.'(s)' : 'Not tracked' }}</dd>
                <dt>Description</dt><dd>{{ $product->description ?: '—' }}</dd>
                <dt>Created / updated</dt><dd>{{ fmt_datetime($product->created_at) }} / {{ fmt_datetime($product->updated_at) }}</dd>
            </dl>
        </div></div>
        <div class="card"><div class="card-header d-flex justify-content-between">Availability history <a class="small fw-normal" href="{{ route('admin.stock.history', ['search' => $product->sku]) }}">Full history</a></div>
            <div class="table-responsive"><table class="table table-sm mb-0 align-middle">
                <thead><tr><th>When</th><th>Change</th><th>Quantity</th><th>Source</th><th>By</th></tr></thead>
                <tbody>
                @forelse ($product->availabilityLogs as $log)
                    <tr><td class="small">{{ fmt_datetime($log->created_at) }}</td>
                        <td class="small">{{ \App\Models\Product::AVAILABILITY[$log->old_availability ?? ''] ?? '—' }} → <strong>{{ \App\Models\Product::AVAILABILITY[$log->new_availability] ?? $log->new_availability }}</strong></td>
                        <td class="small">{{ $log->old_quantity ?? '—' }} → {{ $log->new_quantity ?? '—' }}</td>
                        <td class="small">{{ ucfirst($log->source) }}@if ($log->remarks)<div class="text-muted">{{ $log->remarks }}</div>@endif</td>
                        <td class="small">{{ $log->user?->name ?? 'System' }}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-muted small p-3">No availability changes recorded.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>
@endsection
