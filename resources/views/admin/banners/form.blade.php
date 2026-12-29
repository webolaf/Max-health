@extends('layouts.admin')
@php $editing = $banner->exists; @endphp
@section('title', $editing ? 'Edit Banner' : 'Add Banner')
@section('content')
<x-page-header :title="$editing ? 'Edit banner' : 'Add banner'" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Banners' => route('admin.banners.index'), ($editing ? 'Edit' : 'Add') => null]" />
<div class="row"><div class="col-xl-9">
<form method="POST" action="{{ $editing ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" enctype="multipart/form-data" class="card" novalidate>
    @csrf @if ($editing) @method('PUT') @endif
    <div class="card-body row">
        <div class="col-md-8"><x-input name="title" label="Banner title" :value="$banner->title" required /></div>
        <div class="col-md-4"><x-input name="display_order" type="number" label="Display order" :value="$banner->display_order" min="0" /></div>
        <div class="col-12"><x-input name="description" label="Short description" :value="$banner->description" /></div>
        <div class="col-md-6">
            <x-input name="desktop_image" type="file" label="Desktop image" accept="image/png,image/jpeg,image/webp" :required="! $editing" data-preview="deskPrev" help="Recommended 1600 × 500 px, max 4 MB." />
            <img id="deskPrev" src="{{ $banner->desktop_image ? asset('storage/'.$banner->desktop_image) : '' }}" alt="Desktop preview" class="img-fluid rounded border {{ $banner->desktop_image ? '' : 'd-none' }}">
        </div>
        <div class="col-md-6">
            <x-input name="mobile_image" type="file" label="Mobile image (optional)" accept="image/png,image/jpeg,image/webp" data-preview="mobPrev" help="Recommended 800 × 400 px." />
            <img id="mobPrev" src="{{ $banner->mobile_image ? asset('storage/'.$banner->mobile_image) : '' }}" alt="Mobile preview" class="img-fluid rounded border {{ $banner->mobile_image ? '' : 'd-none' }}" style="max-height:120px">
            @if ($banner->mobile_image)<div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="remove_mobile_image" value="1" id="rmMob"><label for="rmMob" class="form-check-label small">Remove mobile image</label></div>@endif
        </div>
        <div class="col-md-4 mt-3"><x-select name="link_type" label="Opens" :options="\App\Models\Banner::LINK_TYPES" :value="$banner->link_type" required help="Only internal portal pages are allowed." /></div>
        <div class="col-md-8 mt-3">
            <div data-show-when="link_type=company"><x-select name="link_id" id="linkCompany" label="Company" :options="$companies->pluck('name', 'id')" :value="$banner->link_type === 'company' ? $banner->link_id : null" placeholder="Select company" /></div>
            <div data-show-when="link_type=category"><x-select name="link_id" id="linkCategory" label="Category" :options="$categories->pluck('name', 'id')" :value="$banner->link_type === 'category' ? $banner->link_id : null" placeholder="Select category" /></div>
            <div data-show-when="link_type=product"><x-select name="link_id" id="linkProduct" label="Product" :options="$products->mapWithKeys(fn ($p) => [$p->id => $p->name.' · '.$p->pack_size])" :value="$banner->link_type === 'product' ? $banner->link_id : null" placeholder="Select product" /></div>
        </div>
        <div class="col-md-4"><x-input name="starts_at" type="date" label="Start date" :value="optional($banner->starts_at)->format('Y-m-d')" /></div>
        <div class="col-md-4"><x-input name="ends_at" type="date" label="End date" :value="optional($banner->ends_at)->format('Y-m-d')" /></div>
        <div class="col-md-4 pt-md-4"><x-switch name="is_active" label="Enabled" :checked="$editing ? $banner->is_active : true" /></div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end gap-2"><a href="{{ route('admin.banners.index') }}" class="btn btn-light">Cancel</a><button class="btn btn-primary">{{ $editing ? 'Save changes' : 'Add banner' }}</button></div>
</form>
</div></div>
@endsection
