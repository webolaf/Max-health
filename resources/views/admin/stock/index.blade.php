@extends('layouts.admin')
@section('title', 'Stock Availability')
@section('content')
<x-page-header title="Stock Availability" subtitle="Tell retailers what can be ordered. This is not an inventory or accounting system."
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Stock Availability' => null]">
    <a href="{{ route('admin.stock.history') }}" class="btn btn-light btn-sm"><i class="bi bi-clock-history me-1"></i>Change history</a>
    <a href="{{ route('admin.reports.show', 'out-of-stock') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-bar-graph me-1"></i>Out-of-stock report</a>
    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#importBox" aria-expanded="false"><i class="bi bi-upload me-1"></i>Excel update</button>
</x-page-header>

<div class="collapse mb-3" id="importBox">
    <div class="card card-body">
        <div class="row g-3 align-items-end">
            <div class="col-md-7">
                <form method="POST" action="{{ route('admin.stock.import') }}" enctype="multipart/form-data" class="d-flex gap-2 align-items-end">
                    @csrf
                    <div class="flex-grow-1"><label class="form-label" for="stockFile">Availability file</label><input type="file" name="file" id="stockFile" class="form-control form-control-sm" accept=".xlsx,.xls,.csv" required></div>
                    <button class="btn btn-primary btn-sm">Upload</button>
                </form>
            </div>
            <div class="col-md-5 small text-muted">Columns: <code>sku</code>, <code>availability</code> (in_stock / out_of_stock / coming_soon / temporarily_unavailable), <code>available_quantity</code> (blank = not tracked).
                <a href="{{ route('admin.stock.template') }}">Download current availability sheet</a>.</div>
        </div>
    </div>
</div>

<div class="row g-2 mb-3">
    @foreach (\App\Models\Product::AVAILABILITY as $k => $label)
        <div class="col-6 col-lg-3"><a href="{{ route('admin.stock.index', ['availability' => $k]) }}" class="card stat-card py-2">
            <span class="min-w-0"><span class="value d-block fs-5">{{ $counts[$k] ?? 0 }}</span><span class="avail avail-{{ $k }}">{{ $label }}</span></span></a></div>
    @endforeach
</div>

<form class="filter-bar row g-2" method="get">
    <div class="col-lg-4"><input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Name, SKU, generic" aria-label="Search"></div>
    <div class="col-6 col-lg-2"><select name="company" class="form-select form-select-sm" data-autosubmit aria-label="Company"><option value="">All companies</option>@foreach ($companies as $c)<option value="{{ $c->id }}" @selected(request('company') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-6 col-lg-2"><select name="category" class="form-select form-select-sm" data-autosubmit aria-label="Category"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-6 col-lg-2"><select name="availability" class="form-select form-select-sm" data-autosubmit aria-label="Availability"><option value="">Any availability</option>@foreach (\App\Models\Product::AVAILABILITY as $k => $v)<option value="{{ $k }}" @selected(request('availability') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-6 col-lg-2 d-flex gap-2"><button class="btn btn-primary btn-sm flex-grow-1">Filter</button><a href="{{ route('admin.stock.index') }}" class="btn btn-light btn-sm" title="Clear"><i class="bi bi-x-lg"></i></a></div>
</form>

<form method="POST" action="{{ route('admin.stock.bulk') }}" data-bulk-form="sel[]" class="d-flex flex-wrap gap-2 align-items-center mb-2">
    @csrf
    <span class="small text-muted"><span data-selected-count="sel[]">0</span> selected — set to</span>
    <select name="availability" class="form-select form-select-sm w-auto" required aria-label="New availability">@foreach (\App\Models\Product::AVAILABILITY as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
    <button class="btn btn-sm btn-outline-primary" data-requires-selection="sel[]" disabled>Update selected</button>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th style="width:36px"><input type="checkbox" class="form-check-input" data-select-all="sel[]" aria-label="Select all"></th><th>Product</th><th>Current</th><th style="min-width:520px">Update availability</th></tr></thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td><input type="checkbox" class="form-check-input" name="sel[]" value="{{ $p->id }}" aria-label="Select {{ $p->name }}"></td>
                    <td><span class="fw-semibold">{{ $p->name }}</span><div class="small text-muted">{{ $p->sku }} · {{ $p->company->name }} · {{ $p->pack_size }}</div></td>
                    <td><x-availability :product="$p" /><div class="small text-muted">{{ $p->track_quantity ? 'Qty '.$p->available_quantity : 'Qty not tracked' }}</div></td>
                    <td>
                        <form method="POST" action="{{ route('admin.stock.update', $p) }}" class="d-flex flex-wrap gap-2 align-items-center">
                            @csrf @method('PATCH')
                            <select name="availability" class="form-select form-select-sm w-auto" aria-label="Availability for {{ $p->name }}">
                                @foreach (\App\Models\Product::AVAILABILITY as $k => $v)<option value="{{ $k }}" @selected($p->availability === $k)>{{ $v }}</option>@endforeach
                            </select>
                            <div class="form-check form-check-inline m-0 small">
                                <input type="hidden" name="track_quantity" value="0">
                                <input class="form-check-input" type="checkbox" name="track_quantity" value="1" id="tq{{ $p->id }}" @checked($p->track_quantity)>
                                <label class="form-check-label" for="tq{{ $p->id }}">Track qty</label>
                            </div>
                            <input type="number" name="available_quantity" value="{{ $p->available_quantity }}" min="0" class="form-control form-control-sm" style="width:100px" placeholder="Qty" aria-label="Available quantity">
                            <button class="btn btn-sm btn-primary">Save</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4"><x-empty-state icon="bi-box-seam" message="No products match your filters." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $products->links() }}</div>
@endsection
