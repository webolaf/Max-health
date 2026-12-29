@extends('layouts.retailer')
@section('title', 'Products')
@section('content')
@php
    $heading = $activeCompany?->name ?? $activeCategory?->name ?? (request('q') ? 'Results for “'.request('q').'”' : (request('filter') === 'featured' ? 'Featured Products' : (request('filter') === 'new' ? 'New Arrivals' : 'All Products')));
    $hasFilters = request()->hasAny(['q', 'company', 'category', 'availability', 'filter', 'sort']);
@endphp
<div class="container-xl">
    <x-page-header :title="$heading" :subtitle="$products->total().' product(s)'" :breadcrumbs="['Home' => route('retailer.dashboard'), 'Products' => null]">
        <div class="btn-group btn-group-sm" role="group" aria-label="View">
            <a href="{{ request()->fullUrlWithQuery(['view' => 'list']) }}" class="btn btn-outline-primary {{ $view === 'list' ? 'active' : '' }}" aria-label="List view" @if ($view === 'list') aria-current="true" @endif><i class="bi bi-list-ul"></i></a>
            <a href="{{ request()->fullUrlWithQuery(['view' => 'grid']) }}" class="btn btn-outline-primary {{ $view === 'grid' ? 'active' : '' }}" aria-label="Grid view" @if ($view === 'grid') aria-current="true" @endif><i class="bi bi-grid-3x3-gap"></i></a>
        </div>
    </x-page-header>

    <form class="filter-bar row g-2 align-items-end" method="get">
        <input type="hidden" name="view" value="{{ $view }}">
        @if (request('filter'))<input type="hidden" name="filter" value="{{ request('filter') }}">@endif
        <div class="col-12 col-lg-3"><label class="small-label" for="pq">Search</label><input type="search" id="pq" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Name, generic, code, strength"></div>
        <div class="col-6 col-lg-2"><label class="small-label" for="pc">Company</label><select id="pc" name="company" class="form-select form-select-sm" data-autosubmit><option value="">All companies</option>@foreach ($companies as $c)<option value="{{ $c->id }}" @selected(request('company') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-2"><label class="small-label" for="pcat">Category</label><select id="pcat" name="category" class="form-select form-select-sm" data-autosubmit><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-2"><label class="small-label" for="pa">Availability</label><select id="pa" name="availability" class="form-select form-select-sm" data-autosubmit><option value="">Any</option>@foreach (\App\Models\Product::AVAILABILITY as $k => $v)<option value="{{ $k }}" @selected(request('availability') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-1"><label class="small-label" for="ps">Sort</label><select id="ps" name="sort" class="form-select form-select-sm" data-autosubmit><option value="">A–Z</option><option value="za" @selected(request('sort') === 'za')>Z–A</option><option value="newest" @selected(request('sort') === 'newest')>Newest</option></select></div>
        <div class="col-12 col-lg-2 d-flex gap-2"><button class="btn btn-primary btn-sm flex-grow-1">Apply</button>
            @if ($hasFilters)<a href="{{ route('retailer.products.index', ['view' => $view]) }}" class="btn btn-light btn-sm text-nowrap">Clear filters</a>@endif</div>
    </form>

    @unless ($canOrderRestricted)
        <div class="alert alert-warning small py-2"><i class="bi bi-shield-lock me-1"></i>Products marked “Licence required” can be ordered once Max Health Care verifies a valid drug licence for your store.</div>
    @endunless

    @if ($products->isEmpty())
        <div class="card"><x-empty-state icon="bi-search" message="No products match your search or filters.">@if ($hasFilters)<a href="{{ route('retailer.products.index') }}" class="btn btn-outline-primary btn-sm">Clear filters</a>@endif</x-empty-state></div>
    @elseif ($view === 'grid')
        <div class="row g-2 g-md-3">
            @foreach ($products as $p)<div class="col-6 col-md-4 col-xl-3">@include('retailer.products._card', ['p' => $p])</div>@endforeach
        </div>
    @else
        <div class="card overflow-hidden">@foreach ($products as $p)@include('retailer.products._row', ['p' => $p])@endforeach</div>
    @endif
    <div class="mt-3">{{ $products->links() }}</div>
</div>
@endsection
