@extends('layouts.retailer')
@section('title', 'Order Placed')
@section('content')
<div class="container-xl">
    <div class="row justify-content-center"><div class="col-lg-7">
        <div class="card text-center mt-3"><div class="card-body p-4 p-md-5">
            <div class="stat-icon tone-success mx-auto mb-3" style="width:64px;height:64px;font-size:2rem"><i class="bi bi-check2-circle"></i></div>
            <h1 class="h4 fw-bold">Order submitted successfully</h1>
            <p class="text-muted">Thank you! Max Health Care has received your order and will confirm it shortly.</p>
            <div class="bg-light rounded p-3 mb-4">
                <div class="small-label">Order number</div>
                <div class="fs-5 fw-bold text-primary user-select-all">{{ $order->order_number }}</div>
                <div class="small text-muted">{{ fmt_datetime($order->order_date) }} · {{ $order->total_items }} products · {{ collect($order->quantitiesByUnit())->map(fn ($q, $u) => $q.' '.ucfirst($u))->implode(', ') }}</div>
            </div>
            <div class="d-flex flex-wrap gap-2 justify-content-center">
                <a href="{{ route('retailer.orders.pdf', [$order, 'download' => 1]) }}" class="btn btn-outline-primary"><i class="bi bi-file-earmark-pdf me-1"></i>Download order PDF</a>
                <a href="{{ route('retailer.orders.show', $order) }}" class="btn btn-outline-secondary">View order</a>
                <a href="{{ route('retailer.products.index') }}" class="btn btn-primary">Continue ordering</a>
            </div>
        </div></div>
    </div></div>
</div>
@endsection
