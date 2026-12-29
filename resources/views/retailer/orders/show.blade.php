@extends('layouts.retailer')
@section('title', $order->order_number)
@section('content')
@php
    $steps = ['pending', 'confirmed', 'processing', 'dispatched', 'completed'];
    $reached = $order->statusLogs->pluck('to_status')->all();
    $showConfirmed = $order->items->contains(fn ($i) => $i->confirmed_qty !== null);
    $pdfName = \App\Services\PdfService::fileName($order->order_number);
@endphp
<div class="container-xl">
    <x-page-header :title="'Order '.$order->order_number" :subtitle="fmt_datetime($order->order_date)" :breadcrumbs="['Home' => route('retailer.dashboard'), 'My Orders' => route('retailer.orders.index'), $order->order_number => null]">
        <a href="{{ route('retailer.orders.pdf', [$order, 'download' => 1]) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-download me-1"></i>PDF</a>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-print-pdf="{{ route('retailer.orders.pdf', $order) }}"><i class="bi bi-printer me-1"></i>Print</button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-share-pdf="{{ route('retailer.orders.pdf', $order) }}" data-filename="{{ $pdfName }}"><i class="bi bi-share me-1"></i>Share</button>
        <x-action-form :action="route('retailer.orders.reorder', $order)" btn="btn-sm btn-primary"><i class="bi bi-arrow-repeat me-1"></i>Reorder</x-action-form>
    </x-page-header>

    @if ($order->status === 'awaiting_retailer_confirmation')
        <div class="card border-warning mb-3"><div class="card-body">
            <h2 class="h6 fw-bold text-warning-emphasis"><i class="bi bi-pencil-square me-1"></i>Max Health Care modified this order</h2>
            <p class="small mb-2">Some confirmed quantities differ from what you requested (highlighted below). Please accept or decline the modified order.@if ($order->admin_remarks) <br><strong>Note:</strong> {{ $order->admin_remarks }}@endif</p>
            <form method="POST" action="{{ route('retailer.orders.respond', $order) }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-6"><input type="text" name="remarks" class="form-control form-control-sm" maxlength="500" placeholder="Optional message" aria-label="Optional message"></div>
                <div class="col-md-6 d-flex gap-2">
                    <button name="decision" value="accept" class="btn btn-success btn-sm flex-grow-1"><i class="bi bi-check2 me-1"></i>Accept modified order</button>
                    <button name="decision" value="decline" class="btn btn-outline-danger btn-sm flex-grow-1" data-no-spinner="1"><i class="bi bi-x me-1"></i>Decline</button>
                </div>
            </form>
        </div></div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3"><div class="card-body">
                <div class="d-flex flex-wrap gap-3 justify-content-between">
                    <div><div class="small-label">Status</div><x-status-badge :status="$order->status" class="fs-6" /></div>
                    <div><div class="small-label">Products</div>{{ $order->total_items }}</div>
                    <div><div class="small-label">Requested</div>{{ collect($order->quantitiesByUnit())->map(fn ($q, $u) => $q.' '.ucfirst($u))->implode(', ') }}</div>
                </div>
                @unless (in_array($order->status, ['rejected', 'cancelled']))
                    <div class="d-flex justify-content-between mt-4 small text-center" aria-label="Order progress">
                        @foreach ($steps as $step)
                            @php $done = in_array($step, $reached) || array_search($order->status, $steps) >= array_search($step, $steps) && in_array($order->status, $steps); @endphp
                            <div class="flex-fill">
                                <div class="mx-auto rounded-circle d-grid {{ $done ? 'bg-primary text-white' : 'bg-light text-muted border' }}" style="width:30px;height:30px;place-items:center"><i class="bi {{ $done ? 'bi-check' : 'bi-circle' }}"></i></div>
                                <div class="{{ $done ? 'fw-semibold' : 'text-muted' }} mt-1">{{ \App\Models\Order::STATUSES[$step] }}</div>
                            </div>
                        @endforeach
                    </div>
                @endunless
            </div></div>
            <div class="card">
                <div class="card-header">Ordered products</div>
                <div class="table-responsive"><table class="table align-middle mb-0">
                    <thead><tr><th>#</th><th>Product</th><th>Pack · Unit</th><th class="text-end">Requested</th>@if ($showConfirmed)<th class="text-end">Confirmed</th>@endif<th>Free</th></tr></thead>
                    <tbody>
                    @foreach ($order->items as $i => $item)
                        <tr class="{{ $item->isModified() ? 'table-warning' : '' }}">
                            <td class="text-muted">{{ $i + 1 }}</td>
                            <td><span class="fw-semibold">{{ $item->product_name }}</span> <span class="small text-muted">{{ $item->strength }}</span><div class="small text-muted">{{ $item->company_name }}</div></td>
                            <td class="small">{{ $item->pack_size }}<div class="text-muted">{{ ucfirst($item->order_unit) }}</div></td>
                            <td class="text-end">{{ $item->requested_qty }}</td>
                            @if ($showConfirmed)<td class="text-end fw-semibold">{{ $item->confirmed_qty ?? '—' }}</td>@endif
                            <td class="small text-success">{{ $item->free_qty ? '+'.$item->free_qty : '' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3"><div class="card-header">Delivery address</div><div class="card-body small">{!! nl2br(e($order->delivery_address)) !!}</div></div>
            @if ($order->remarks || $order->admin_remarks)
                <div class="card mb-3"><div class="card-body small">
                    @if ($order->remarks)<div class="small-label">Your remarks</div><p>{{ $order->remarks }}</p>@endif
                    @if ($order->admin_remarks)<div class="small-label">Remarks from Max Health Care</div><p class="mb-0">{{ $order->admin_remarks }}</p>@endif
                </div></div>
            @endif
            <div class="card"><div class="card-header">Status timeline</div><div class="card-body">
                <ul class="timeline">
                    @foreach ($order->statusLogs as $log)
                        <li class="done"><span class="dot"></span>
                            <div class="fw-semibold small">{{ $log->label() }}</div>
                            <div class="small text-muted">{{ fmt_datetime($log->created_at) }}</div>
                            @if ($log->remarks)<div class="small">{{ $log->remarks }}</div>@endif
                        </li>
                    @endforeach
                </ul>
            </div></div>
        </div>
    </div>
</div>
@endsection
