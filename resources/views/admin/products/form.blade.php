@extends('layouts.admin')
@php $editing = $product->exists; @endphp
@section('title', $editing ? 'Edit Product' : 'Add Product')
@section('content')
<x-page-header :title="$editing ? 'Edit '.$product->name : 'Add Product'"
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Products' => route('admin.products.index'), ($editing ? 'Edit' : 'Add') => null]" />
<form method="POST" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" novalidate>
    @csrf @if ($editing) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card mb-3"><div class="card-header">Product information</div>
                <div class="card-body row">
                    <div class="col-md-8"><x-input name="name" label="Product name" :value="$product->name" required /></div>
                    <div class="col-md-4"><x-input name="sku" label="Product code / SKU" :value="$product->sku" required class="text-uppercase" /></div>
                    <div class="col-md-6"><x-select name="company_id" label="Pharmaceutical company" :options="$companies->mapWithKeys(fn ($c) => [$c->id => $c->name.($c->is_active ? '' : ' (inactive)')])" :value="$product->company_id" placeholder="Select company" required /></div>
                    <div class="col-md-6"><x-select name="category_id" label="Category" :options="$categories->mapWithKeys(fn ($c) => [$c->id => $c->name.($c->is_active ? '' : ' (inactive)')])" :value="$product->category_id" placeholder="Select category" required /></div>
                    <div class="col-md-8"><x-input name="generic_name" label="Generic name / composition" :value="$product->generic_name" /></div>
                    <div class="col-md-4"><x-input name="strength" label="Strength" :value="$product->strength" placeholder="e.g. 500 mg" /></div>
                    <div class="col-12"><x-input name="description" type="textarea" label="Description" :value="$product->description" rows="3" /></div>
                </div>
            </div>
            <div class="card mb-3"><div class="card-header">Ordering rules</div>
                <div class="card-body row">
                    <div class="col-md-4"><x-input name="pack_size" label="Pack size" :value="$product->pack_size" required placeholder="e.g. 10 x 10" /></div>
                    <div class="col-md-4"><x-select name="order_unit" label="Order unit" :options="collect(config('mhc.order_units'))->mapWithKeys(fn ($u) => [$u => ucfirst($u)])" :value="$product->order_unit" required /></div>
                    <div class="col-md-2 col-6"><x-input name="min_order_qty" type="number" label="Min qty" :value="$product->min_order_qty" min="1" required /></div>
                    <div class="col-md-2 col-6"><x-input name="max_order_qty" type="number" label="Max qty" :value="$product->max_order_qty" min="1" max="100" help="Blank = 100 (maximum allowed)" /></div>
                    <div class="col-md-8"><x-input name="scheme_details" label="Scheme details (text)" :value="$product->scheme_details" help="Optional free text. Use Offers & Schemes for automatic free-quantity calculation." /></div>
                    <div class="col-md-4"><x-input name="display_order" type="number" label="Display order" :value="$product->display_order ?? 0" min="0" /></div>
                    <div class="col-12 mt-2">
                        <x-switch name="requires_drug_license" label="Requires a valid, verified retailer drug licence" :checked="$editing ? $product->requires_drug_license : true"
                            help="Turn off for general items (soap, toothpaste, sanitizer…) that any active retailer may order." />
                    </div>
                    <div class="col-12"><x-input name="restriction_note" label="Restriction note (optional)" :value="$product->restriction_note" placeholder="e.g. Schedule H drug" /></div>
                </div>
            </div>
            <div class="card mb-3"><div class="card-header">Pricing &amp; tax <span class="fw-normal small text-muted">· optional, informational only</span></div>
                <div class="card-body row">
                    <div class="col-md-3 col-6"><x-input name="mrp" type="number" label="MRP" :value="$product->mrp" step="0.01" min="0" prefix="Rs." /></div>
                    <div class="col-md-3 col-6"><x-input name="wholesale_rate" type="number" label="Wholesale rate" :value="$product->wholesale_rate" step="0.01" min="0" prefix="Rs." /></div>
                    <div class="col-md-3 col-6"><x-input name="hsn_code" label="HSN code" :value="$product->hsn_code" inputmode="numeric" /></div>
                    <div class="col-md-3 col-6"><x-select name="gst_rate" label="GST rate %" :options="\App\Models\Product::gstOptions()" :value="\App\Models\Product::gstKey($product->gst_rate)" placeholder="Not set" /></div>
                    <div class="col-12 small text-muted">Retailers see prices only when <a href="{{ route('admin.settings.edit', ['tab' => 'orders']) }}">price visibility</a> is turned on. No payment is ever collected.</div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card mb-3"><div class="card-header">Availability</div>
                <div class="card-body">
                    <x-select name="availability" label="Product availability" :options="\App\Models\Product::AVAILABILITY" :value="$product->availability ?? 'in_stock'" required />
                    <x-switch name="track_quantity" label="Maintain available quantity" :checked="$product->track_quantity" help="Confirmed orders cannot exceed the available quantity." />
                    <div data-show-when="track_quantity=1"><x-input name="available_quantity" type="number" label="Available quantity" :value="$product->available_quantity" min="0" /></div>
                </div>
            </div>
            <div class="card mb-3"><div class="card-header">Visibility</div>
                <div class="card-body">
                    <x-switch name="is_active" label="Active" :checked="$editing ? $product->is_active : true" />
                    <x-switch name="is_featured" label="Featured product" :checked="$product->is_featured" />
                    <x-switch name="is_new_arrival" label="New arrival" :checked="$product->is_new_arrival" />
                    @unless ($editing)<x-switch name="announce" label="Announce to all retailers" :checked="false" help="Sends an in-app notification." />@endunless
                </div>
            </div>
            <div class="card mb-3"><div class="card-header">Product image</div>
                <div class="card-body">
                    <img id="productPreview" src="{{ $product->imageUrl() }}" alt="Product image preview" class="img-fluid border rounded mb-2 {{ $product->imageUrl() ? '' : 'd-none' }}" style="max-height:160px">
                    <x-input name="image" type="file" accept="image/png,image/jpeg,image/webp" data-preview="productPreview" help="Optional. PNG, JPG or WEBP up to 2 MB." />
                    @if ($product->image)<div class="form-check"><input type="hidden" name="remove_image" value="0"><input class="form-check-input" type="checkbox" name="remove_image" value="1" id="rmImg"><label for="rmImg" class="form-check-label small">Remove image</label></div>@endif
                </div>
            </div>
            <div class="d-grid gap-2">
                <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>{{ $editing ? 'Save changes' : 'Add product' }}</button>
                <a href="{{ $editing ? route('admin.products.show', $product) : route('admin.products.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </div>
    </div>
</form>
@endsection
