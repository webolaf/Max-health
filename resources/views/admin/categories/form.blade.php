@extends('layouts.admin')
@php $editing = $category->exists; @endphp
@section('title', $editing ? 'Edit Category' : 'Add Category')
@section('content')
<x-page-header :title="$editing ? 'Edit '.$category->name : 'Add Category'" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Categories' => route('admin.categories.index'), ($editing ? 'Edit' : 'Add') => null]" />
<div class="row"><div class="col-xl-8">
<form method="POST" action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}" enctype="multipart/form-data" class="card" novalidate>
    @csrf @if ($editing) @method('PUT') @endif
    <div class="card-body row">
        <div class="col-md-8"><x-input name="name" label="Category name" :value="$category->name" required /></div>
        <div class="col-md-4"><x-input name="display_order" type="number" label="Display order" :value="$category->display_order" min="0" /></div>
        <div class="col-md-6"><x-input name="icon" label="Icon" :value="$category->icon" help="Bootstrap icon class, e.g. bi-capsule, bi-droplet, bi-prescription2." /></div>
        <div class="col-md-6">
            <x-input name="image" type="file" label="Category image (optional)" accept="image/png,image/jpeg,image/webp" data-preview="catPreview" />
            <img id="catPreview" src="{{ $category->imageUrl() }}" alt="Preview" class="border rounded p-1 {{ $category->imageUrl() ? '' : 'd-none' }}" style="max-height:60px">
            @if ($category->image)<div class="form-check mt-2"><input type="hidden" name="remove_image" value="0"><input class="form-check-input" type="checkbox" name="remove_image" value="1" id="rmImg"><label for="rmImg" class="form-check-label small">Remove image</label></div>@endif
        </div>
        <div class="col-12"><x-input name="description" type="textarea" label="Description" :value="$category->description" /></div>
        <div class="col-12"><x-switch name="is_active" label="Active" :checked="$editing ? $category->is_active : true" /></div>
    </div>
    <div class="card-footer bg-white d-flex gap-2 justify-content-end">
        <a href="{{ route('admin.categories.index') }}" class="btn btn-light">Cancel</a>
        <button class="btn btn-primary">{{ $editing ? 'Save changes' : 'Add category' }}</button>
    </div>
</form>
</div></div>
@endsection
