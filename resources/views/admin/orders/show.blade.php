@extends('layouts.admin')
@section('title', $order->order_number)
@section('content')
@php
    $actionLabels = ['confirmed' => ['Confirm order', 'btn-success', 'bi-check2-circle'], 'processing' => ['Mark as processing', 'btn-primary', 'bi-gear'],
        'dispatched' => ['Mark as dispatched', 'btn-primary', 'bi-truck'], 'completed' => ['Mark as completed', 'btn-success', 'bi-bag-check'],
        'rejected' => ['Reject order', 'btn-outline-danger', 'bi-x-circle'], 'cancelled' => ['Cancel order', 'btn-outline-danger', 'bi-slash-circle']];
    $retailer = $order->retailer;
@endphp
<x-page-header :title="'Order '.$order->order_number" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Orders' => route('admin.orders.index'), $order->order_number => null]">
    <a href="{{ route('admin.orders.pdf', $order) }}" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>View PDF</a>
    <button type="button" class="btn btn-outline-secondary btn-sm" data-print-pdf="{{ route('admin.orders.pdf', $order) }}"><i class="bi bi-printer me-1"></i>Print</button>
    <a href="{{ route('admin.orders.pdf', [$order, 'download' => 1]) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-download me-1"></i>Download</a>
    <a href="{{ route('admin.orders.export', $order) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
</x-page-header>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card mb-3">
            <div class="card-body d-flex flex-wrap gap-3 justify-content-between align-items-center">
                <div><div class="small-label">Status</div><x-status-badge :status="$order->status" class="fs-6" /></div>
                <div><div class="small-label">Order date</div>{{ fmt_datetime($order->order_date) }}</div>
                <div><div class="small-label">Products</div>{{ $order->total_items }}</div>
                <div><div class="small-label">Requested quantities</div>{{ collect($order->quantitiesByUnit())->map(fn ($q, $u) => $q.' '.ucfirst($u))->implode(', ') }}</div>
            </div>
            @if ($actions)
                <div class="card-footer bg-white">
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($actions as $to)
                            @php [$label, $cls, $icon] = $actionLabels[$to]; $needsReason = in_array($to, ['rejected', 'cancelled']); @endphp
                            <button type="button" class="btn btn-sm {{ $cls }}" data-bs-toggle="modal" data-bs-target="#statusModal{{ $to }}"><i class="bi {{ $icon }} me-1"></i>{{ $label }}</button>
                            <div class="modal fade" id="statusModal{{ $to }}" tabindex="-1" aria-labelledby="statusTitle{{ $to }}" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="modal-content">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $to }}">
                                        <div class="modal-header"><h2 class="modal-title fs-5" id="statusTitle{{ $to }}">{{ $label }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                                        <div class="modal-body">
                                            @if ($to === 'confirmed')<p class="small">The order is confirmed with the <strong>requested quantities</strong>. To change quantities, use <em>Modify quantities</em> instead.</p>@endif
                                            <label class="form-label {{ $needsReason ? 'required' : '' }}" for="remarks{{ $to }}">Remarks for the retailer</label>
                                            <textarea name="remarks" id="remarks{{ $to }}" class="form-control" rows="3" maxlength="1000" @required($needsReason)></textarea>
                                        </div>
                                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button><button class="btn {{ str_replace('btn-outline-', 'btn-', $cls) }}">{{ $label }}</button></div>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('admin.orders.modify', $order) }}" class="card mb-3" data-confirm="Save these confirmed quantities? If any quantity differs from what the retailer requested, the retailer will be asked to confirm the modified order.">
            @csrf
            <div class="card-header d-flex justify-content-between align-items-center">Ordered products
                @if ($canModify)<span class="small fw-normal text-muted">Edit the <strong>Confirmed qty</strong> column to modify</span>@endif</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>#</th><th>Product</th><th>Company</th><th>Pack · Unit</th><th class="text-end">Requested</th><th style="width:130px">Confirmed qty</th><th>Free</th>@if ($order->items->contains(fn ($i) => $i->product?->track_quantity))<th>Available</th>@endif</tr></thead>
                    <tbody>
                    @foreach ($order->items as $i => $item)
                        <tr class="{{ $item->isModified() ? 'table-warning' : '' }}">
                            <td class="text-muted">{{ $i + 1 }}</td>
                            <td><span class="fw-semibold">{{ $item->product_name }}</span> @if ($item->strength)<span class="small text-muted">{{ $item->strength }}</span>@endif<div class="small text-muted">{{ $item->sku }}</div></td>
                            <td class="small">{{ $item->company_name }}</td>
                            <td class="small">{{ $item->pack_size }}<div class="text-muted">{{ ucfirst($item->order_unit) }}</div></td>
                            <td class="text-end fw-semibold">{{ $item->requested_qty }}</td>
                            <td>
                                @if ($canModify)
                                    <input type="number" name="quantities[{{ $item->id }}]" value="{{ old('quantities.'.$item->id, $item->confirmed_qty ?? $item->requested_qty) }}" min="0" max="{{ $item->requested_qty }}" class="form-control form-control-sm" aria-label="Confirmed quantity for {{ $item->product_name }}">
                                @else
                                    {{ $item->confirmed_qty ?? '—' }}
                                @endif
                            </td>
                            <td class="small">@if ($item->free_qty)<span class="scheme-chip">+{{ $item->free_qty }}</span>@endif @if ($item->scheme_text)<div class="text-muted">{{ $item->scheme_text }}</div>@endif</td>
                            @if ($order->items->contains(fn ($i) => $i->product?->track_quantity))<td class="small">{{ $item->product?->track_quantity ? $item->product->available_quantity : '—' }}</td>@endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($canModify)
                <div class="card-footer bg-white row g-2 align-items-end">
                    <div class="col-md-9"><label class="form-label" for="modRemarks">Reason / remarks for the retailer</label><input type="text" name="remarks" id="modRemarks" class="form-control form-control-sm" maxlength="1000" placeholder="e.g. Limited stock this week"></div>
                    <div class="col-md-3 d-grid"><button class="btn btn-primary btn-sm"><i class="bi bi-pencil-square me-1"></i>Save quantities</button></div>
                </div>
            @endif
        </form>

        @if ($order->revisions->isNotEmpty())
            <div class="card mb-3"><div class="card-header">Quantity modification history</div>
                <div class="table-responsive"><table class="table table-sm mb-0">
                    <thead><tr><th>When</th><th>Product</th><th>Requested</th><th>Previous</th><th>New</th><th>By</th><th>Remarks</th></tr></thead>
                    <tbody>@foreach ($order->revisions as $rev)
                        <tr class="small"><td>{{ fmt_datetime($rev->created_at) }}</td><td>{{ $rev->item->product_name }}</td><td>{{ $rev->requested_qty }}</td><td>{{ $rev->previous_qty ?? '—' }}</td><td class="fw-semibold">{{ $rev->new_qty }}</td><td>{{ $rev->user?->name }}</td><td>{{ $rev->remarks }}</td></tr>
                    @endforeach</tbody>
                </table></div>
            </div>
        @endif
    </div>

    <div class="col-xl-4">
        <div class="card mb-3"><div class="card-header">Retailer</div><div class="card-body small">
            <div class="fw-semibold fs-6">{{ $order->store_name }}</div>
            <div class="text-muted mb-2">{{ $order->retailer_code }}</div>
            <div><i class="bi bi-telephone me-1"></i><a href="tel:{{ $order->mobile }}">{{ $order->mobile }}</a></div>
            @if ($order->gst_number)<div><i class="bi bi-receipt me-1"></i>GSTIN {{ $order->gst_number }}</div>@endif
            @if ($retailer)<div class="mt-2"><a href="{{ route('admin.retailers.show', $retailer->id) }}">View retailer profile</a> · Licence: {{ ucfirst($retailer->licenseStatus()) }}</div>@endif
        </div></div>
        <div class="card mb-3"><div class="card-header">Delivery address</div><div class="card-body small">{!! nl2br(e($order->delivery_address)) !!}</div></div>
        <div class="card mb-3"><div class="card-header">Remarks</div><div class="card-body small">
            <div class="small-label">Retailer remarks</div><p>{{ $order->remarks ?: '—' }}</p>
            <div class="small-label">Admin remarks</div><p class="mb-0">{{ $order->admin_remarks ?: '—' }}</p>
        </div></div>
        <div class="card"><div class="card-header">Status history</div><div class="card-body">
            <ul class="timeline">
                @foreach ($order->statusLogs as $log)
                    <li class="done"><span class="dot"></span>
                        <div class="fw-semibold small">{{ $log->label() }}</div>
                        <div class="small text-muted">{{ fmt_datetime($log->created_at) }} · {{ $log->user?->name ?? 'System' }}@if ($log->from_status) · from {{ $log->label('from_status') }}@endif</div>
                        @if ($log->remarks)<div class="small">{{ $log->remarks }}</div>@endif
                    </li>
                @endforeach
            </ul>
        </div></div>
    </div>
</div>
@endsection
