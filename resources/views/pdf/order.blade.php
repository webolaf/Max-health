<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $order->order_number }}</title>@include('pdf._styles')
<style>
    .footer { border-top: 1px solid #d6dbe4; }
    .footer .pn:after { content: "Page " counter(page); }
    h1.title { font-size: 20px; margin: 6px 0 12px; }
    .info td { padding: 8px 9px; }
    .info td.k { width: 16%; }
    .lead { font-size: 8.8px; margin: 0 0 4px; }
    .items td { padding: 6px 5px; }
    .items .sub { font-size: 7.8px; color: #6b7280; }
    .totals { width: 37%; margin-left: 63%; margin-top: 0; }
    .totals td { padding: 6px 9px; }
    .totals tr.grand td { font-size: 11.5px; color: #123D87; }
    .terms-title { color: #123D87; font-weight: bold; font-size: 11px; margin: 10px 0 3px; }
    .terms ol { margin: 0; padding-left: 14px; }
    .sign { margin-top: 14px; }
    .sign th { border: 1px solid #cfd6e3; padding: 8px 9px; text-align: left; font-size: 9px; width: 50%; }
    .sign td { height: 70px; vertical-align: bottom; }
    .thanks { text-align: center; font-size: 10px; margin-top: 12px; }
</style>
</head>
<body>
@php
    $shortName = strtoupper($s->get('company_short_name') ?: $s->get('company_name'));
    $priced = $amounts !== null;
    $terms = collect(preg_split('/\R/', (string) $s->get('order_terms')))->map(fn ($t) => trim($t))->filter()->values();
@endphp
<div class="footer">{{ $shortName }} &nbsp;|&nbsp; RETAILER ORDER &nbsp;|&nbsp; {{ $order->order_number }} &nbsp;·&nbsp; Order document only, not a GST tax invoice.<span class="pn"></span></div>
@include('pdf._header')
<h1 class="title">RETAILER ORDER</h1>

<table class="info">
    <tr><td class="k">Order Number</td><td>{{ $order->order_number }}</td><td class="k">Order Date</td><td>{{ $order->order_date->format('d / m / Y') }}</td></tr>
    <tr><td class="k">Medical Store</td><td>{{ $order->store_name }}</td><td class="k">Retailer ID</td><td>{{ $order->retailer_code }}</td></tr>
    <tr><td class="k">Delivery Address</td><td>{{ $order->delivery_address }}</td><td class="k">Retailer GSTIN</td><td>{{ $order->gst_number ?: '—' }}</td></tr>
    <tr><td class="k">Mobile</td><td>{{ $order->mobile }}</td><td class="k">Order Status</td><td>{{ $order->statusLabel() }}</td></tr>
</table>

<div class="section">ORDER DETAILS</div>
<p class="lead">Please supply the following items in accordance with the quantities stated below:</p>
<table class="items">
    <thead><tr>
        <th style="width:5%">Sl.</th>
        <th>Medicine / Product Description</th>
        <th style="width:10%">Pack</th>
        <th style="width:8%" class="r">Qty</th>
        @if ($priced)<th style="width:10%" class="r">Rate (Rs.)</th><th style="width:12%" class="r">Amount (Rs.)</th>@endif
        <th style="width:10%">Batch No.</th>
        <th style="width:10%">Expiry</th>
    </tr></thead>
    <tbody>
    @foreach ($order->items as $i => $item)
        @php $qty = $item->confirmed_qty ?? $item->requested_qty; $line = $amounts['lines'][$item->id] ?? null; @endphp
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $item->product_name }}@if ($item->strength && ! \Illuminate\Support\Str::contains($item->product_name, $item->strength, true)) {{ $item->strength }}@endif
                <div class="sub">{{ $item->company_name }}@if ($item->free_qty) · Scheme: +{{ $item->free_qty }} free @endif</div></td>
            <td>{{ $item->pack_size }}</td>
            <td class="r">{{ $qty }}<div class="sub">{{ ucfirst($item->order_unit) }}</div>@if ($item->confirmed_qty !== null && $item->confirmed_qty != $item->requested_qty)<div class="sub">ordered {{ $item->requested_qty }}</div>@endif</td>
            @if ($priced)
                <td class="r">{{ $line['rate'] !== null ? inr($line['rate'], false) : '—' }}</td>
                <td class="r">{{ $line['amount'] !== null ? inr($line['amount'], false) : '—' }}</td>
            @endif
            <td>At dispatch</td>
            <td>At dispatch</td>
        </tr>
    @endforeach
    </tbody>
</table>

@if ($priced)
    <table class="totals avoid-break">
        <tr><td>Subtotal</td><td>{{ inr($amounts['subtotal']) }}</td></tr>
        @forelse ($amounts['gst'] as $rate => $tax)
            <tr><td>GST @ {{ $rate }}%*</td><td>{{ inr($tax) }}</td></tr>
        @empty
            <tr><td>GST*</td><td>{{ inr(0) }}</td></tr>
        @endforelse
        <tr class="grand"><td>Grand Total</td><td>{{ inr($amounts['total']) }}</td></tr>
    </table>
    <div class="note">*Rates as on the order date{{ $order->items->whereNotNull('confirmed_qty')->isNotEmpty() ? ', for the confirmed quantities' : '' }}. GST is indicative; batch, HSN and final GST are stated on the GST tax invoice issued at dispatch.@if ($amounts['unpriced']) {{ $amounts['unpriced'] }} item(s) without a rate are not included in the totals.@endif This is an order document, not a GST tax invoice or payment receipt.</div>
@else
    <div class="note">Quantities only. Rates, batch, HSN and GST are stated on the GST tax invoice issued at dispatch. This is an order document, not a GST tax invoice or payment receipt.</div>
@endif

@if ($order->remarks || $order->admin_remarks)
    <table class="info avoid-break" style="margin-top:8px">
        @if ($order->remarks)<tr><td class="k" style="width:22%">Order Remarks</td><td>{{ $order->remarks }}</td></tr>@endif
        @if ($order->admin_remarks)<tr><td class="k" style="width:22%">Remarks from {{ \Illuminate\Support\Str::title($s->get('company_short_name') ?: 'us') }}</td><td>{{ $order->admin_remarks }}</td></tr>@endif
    </table>
@endif

@if ($terms->isNotEmpty())
    <div class="avoid-break">
        <div class="terms-title">TERMS &amp; CONDITIONS</div>
        <div class="terms">
            @foreach ($terms as $n => $term)<div>{{ $n + 1 }}. {{ $term }}</div>@endforeach
            <div>{{ $terms->count() + 1 }}. Delivery Address: {{ $order->store_name }}, {{ $order->delivery_address }}.</div>
        </div>
    </div>
@endif

<table class="sign avoid-break">
    <tr><th>Retailer Acceptance: {{ $order->store_name }}</th><th>For {{ $s->get('company_name') }}</th></tr>
    <tr>
        <td>Authorised Signature &amp; Stamp<br>Date: ____________________</td>
        <td>@if ($signature)<img src="{{ $signature }}" alt="signature">@endif @if ($stamp)<img src="{{ $stamp }}" alt="stamp">@endif
            @if ($signature || $stamp)<br>@endif Authorised Signature &amp; Stamp<br>Date: ____________________</td>
    </tr>
</table>

<div class="thanks">{{ $s->get('pdf_footer') ?: 'Thank you for your business.' }}</div>
</body></html>
