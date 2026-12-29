@extends('layouts.admin')
@php $editing = $company->exists; @endphp
@section('title', $editing ? 'Edit Company' : 'Add Company')
@section('content')
<x-page-header :title="$editing ? 'Edit '.$company->name : 'Add Company'" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Companies' => route('admin.companies.index'), ($editing ? 'Edit' : 'Add') => null]" />
<div class="row"><div class="col-xl-8">
<form method="POST" action="{{ $editing ? route('admin.companies.update', $company) : route('admin.companies.store') }}" enctype="multipart/form-data" class="card" novalidate>
    @csrf @if ($editing) @method('PUT') @endif
    <div class="card-body row">
        <div class="col-md-8"><x-input name="name" label="Company name" :value="$company->name" required /></div>
        <div class="col-md-4"><x-input name="code" label="Company code" :value="$company->code" required maxlength="20" class="text-uppercase" help="Used in Excel imports, e.g. MENDINE." /></div>
        <div class="col-12"><x-input name="description" type="textarea" label="Description" :value="$company->description" /></div>
        <div class="col-md-4"><x-input name="display_order" type="number" label="Display order" :value="$company->display_order" min="0" /></div>
        <div class="col-md-8">
            <x-input name="logo" type="file" label="Company logo" accept="image/png,image/jpeg,image/webp" data-preview="logoPreview" help="PNG, JPG or WEBP up to 2 MB." />
            <img id="logoPreview" src="{{ $company->logoUrl() }}" alt="Logo preview" class="border rounded p-1 bg-white {{ $company->logoUrl() ? '' : 'd-none' }}" style="max-height:70px">
            @if ($company->logo)<div class="form-check mt-2"><input type="hidden" name="remove_logo" value="0"><input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="rmLogo"><label for="rmLogo" class="form-check-label small">Remove current logo</label></div>@endif
        </div>
        <div class="col-12 mt-3"><x-switch name="is_active" label="Active (visible to retailers)" :checked="$editing ? $company->is_active : true" /></div>
    </div>
    <div class="card-footer bg-white d-flex gap-2 justify-content-end">
        <a href="{{ route('admin.companies.index') }}" class="btn btn-light">Cancel</a>
        <button class="btn btn-primary">{{ $editing ? 'Save changes' : 'Add company' }}</button>
    </div>
</form>
</div></div>
@endsection
