@extends('layouts.admin')
@php $editing = $scheme->exists; @endphp
@section('title', $editing ? 'Edit Scheme' : 'New Scheme')
@section('content')
<x-page-header :title="$editing ? 'Edit scheme' : 'New scheme'" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Schemes' => route('admin.schemes.index'), ($editing ? 'Edit' : 'New') => null]" />
<div class="row"><div class="col-xl-8">
<form method="POST" action="{{ $editing ? route('admin.schemes.update', $scheme) : route('admin.schemes.store') }}" class="card" novalidate>
    @csrf @if ($editing) @method('PUT') @endif
    <div class="card-body row">
        <div class="col-12"><x-input name="title" label="Scheme title" :value="$scheme->title" required placeholder="e.g. 10 + 1 Scheme, Limited Period Offer" /></div>
        <div class="col-md-6"><x-select name="company_id" label="Company" :options="$companies->pluck('name', 'id')" :value="$scheme->company_id" placeholder="— Select company —" help="Applies to all products of this company unless a product is chosen." /></div>
        <div class="col-md-6"><x-select name="product_id" label="Specific product (optional)" :options="$products->mapWithKeys(fn ($p) => [$p->id => $p->name.' · '.$p->pack_size.' ('.$p->company?->name.')'])" :value="$scheme->product_id" placeholder="— All products of the company —" /></div>
        <div class="col-md-3 col-6"><x-input name="min_order_qty" type="number" label="Buy quantity" :value="$scheme->min_order_qty" min="1" required /></div>
        <div class="col-md-3 col-6"><x-input name="free_qty" type="number" label="Free quantity" :value="$scheme->free_qty ?? 0" min="0" required /></div>
        <div class="col-md-3 col-6"><x-input name="starts_at" type="date" label="Start date" :value="optional($scheme->starts_at)->format('Y-m-d')" /></div>
        <div class="col-md-3 col-6"><x-input name="ends_at" type="date" label="End date" :value="optional($scheme->ends_at)->format('Y-m-d')" help="Hidden automatically after this date." /></div>
        <div class="col-12"><x-input name="description" type="textarea" label="Description" :value="$scheme->description" rows="2" /></div>
        <div class="col-12"><x-switch name="is_active" label="Active" :checked="$scheme->is_active" />
            @unless ($editing)<x-switch name="announce" label="Announce to all retailers" :checked="false" />@endunless</div>
        <div class="col-12 small text-muted">Free quantity is calculated per multiple of the buy quantity (e.g. 10 + 1: ordering 25 gives 2 free) and is shown separately from ordered quantities.</div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end gap-2"><a href="{{ route('admin.schemes.index') }}" class="btn btn-light">Cancel</a><button class="btn btn-primary">{{ $editing ? 'Save changes' : 'Create scheme' }}</button></div>
</form>
</div></div>
@endsection
