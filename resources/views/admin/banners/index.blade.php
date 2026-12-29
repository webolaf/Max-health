@extends('layouts.admin')
@section('title', 'Banners')
@section('content')
<x-page-header title="Retailer Dashboard Banners" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Banners' => null]">
    <a href="{{ route('admin.banners.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add banner</a>
</x-page-header>
<div class="card"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th style="width:70px">Order</th><th>Banner</th><th>Links to</th><th>Period</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse ($banners as $b)
            <tr>
                <td class="text-muted">{{ $b->display_order }}</td>
                <td><div class="d-flex gap-2 align-items-center"><img src="{{ asset('storage/'.$b->desktop_image) }}" alt="" style="width:120px;height:40px;object-fit:cover" class="rounded border"><span class="fw-semibold">{{ $b->title }}</span></div></td>
                <td class="small">{{ \App\Models\Banner::LINK_TYPES[$b->link_type] }}</td>
                <td class="small">{{ $b->starts_at ? fmt_date($b->starts_at) : 'Now' }} – {{ $b->ends_at ? fmt_date($b->ends_at) : 'No end' }}</td>
                <td><x-active-badge :active="$b->is_active" on="Enabled" off="Disabled" /></td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('admin.banners.edit', $b) }}" class="btn btn-sm btn-outline-secondary" title="Edit" aria-label="Edit"><i class="bi bi-pencil"></i></a>
                    <x-action-form :action="route('admin.banners.status', $b)" method="PATCH" :title="$b->is_active ? 'Disable' : 'Enable'" :btn="'btn-sm '.($b->is_active ? 'btn-outline-warning' : 'btn-outline-success')"><i class="bi bi-power"></i></x-action-form>
                    <x-action-form :action="route('admin.banners.destroy', $b)" method="DELETE" title="Delete" btn="btn-sm btn-outline-danger" confirm="Delete this banner?" confirm-class="btn-danger" confirm-button="Delete"><i class="bi bi-trash"></i></x-action-form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty-state icon="bi-images" message="No banners yet." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div></div>
<div class="mt-3">{{ $banners->links() }}</div>
@endsection
