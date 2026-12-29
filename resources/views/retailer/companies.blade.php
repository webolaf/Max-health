@extends('layouts.retailer')
@section('title', 'Companies')
@section('content')
<div class="container-xl">
    <x-page-header title="Pharmaceutical Companies" :breadcrumbs="['Home' => route('retailer.dashboard'), 'Companies' => null]" />
    <div class="row g-2 g-md-3">
        @forelse ($companies as $c)
            <div class="col-6 col-md-4 col-lg-3 col-xl-2">
                <a href="{{ route('retailer.products.index', ['company' => $c->id]) }}" class="card company-tile">
                    @if ($c->logoUrl())<img src="{{ $c->logoUrl() }}" alt="" class="logo">@else<span class="logo-initials">{{ $c->initials() }}</span>@endif
                    <span class="text-truncate-2">{{ $c->name }}</span>
                    <span class="text-muted fw-normal">{{ $c->products_count }} products</span>
                </a>
            </div>
        @empty
            <div class="col-12"><div class="card"><x-empty-state icon="bi-building" message="No companies available." /></div></div>
        @endforelse
    </div>
</div>
@endsection
