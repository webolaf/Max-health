@extends('layouts.retailer')
@section('title', 'Categories')
@section('content')
<div class="container-xl">
    <x-page-header title="Product Categories" :breadcrumbs="['Home' => route('retailer.dashboard'), 'Categories' => null]" />
    <div class="row g-2 g-md-3">
        @forelse ($categories as $c)
            <div class="col-6 col-md-4 col-xl-3">
                <a href="{{ route('retailer.products.index', ['category' => $c->id]) }}" class="card category-tile">
                    <span class="icon">@if ($c->imageUrl())<img src="{{ $c->imageUrl() }}" alt="" style="width:26px;height:26px;object-fit:contain">@else<i class="bi {{ $c->icon ?: 'bi-capsule' }}"></i>@endif</span>
                    <span class="min-w-0"><span class="d-block text-truncate">{{ $c->name }}</span><span class="d-block small text-muted fw-normal">{{ $c->products_count }} products</span></span>
                </a>
            </div>
        @empty
            <div class="col-12"><div class="card"><x-empty-state icon="bi-grid" message="No categories available." /></div></div>
        @endforelse
    </div>
</div>
@endsection
