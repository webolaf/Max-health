@extends('layouts.admin')
@section('title', $report['title'])
@push('scripts')@if (! empty($report['chart']) && count($report['rows']))<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>@endif @endpush
@section('content')
@php $f = $report['filters']; $q = request()->except('export', 'page'); @endphp
<x-page-header :title="$report['title']" :subtitle="$report['description']" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Reports' => route('admin.reports.index'), $report['title'] => null]">
    <a href="{{ route('admin.reports.show', [$report['type']] + $q + ['export' => 'excel']) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
    <a href="{{ route('admin.reports.show', [$report['type']] + $q + ['export' => 'pdf']) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
</x-page-header>

@if ($f)
<form class="filter-bar row g-2 align-items-end" method="get">
    @if (in_array('date', $f))
        <div class="col-6 col-lg-2"><label class="small-label" for="rFrom">From</label><input type="date" id="rFrom" name="from" value="{{ $filters['from']->toDateString() }}" class="form-control form-control-sm"></div>
        <div class="col-6 col-lg-2"><label class="small-label" for="rTo">To</label><input type="date" id="rTo" name="to" value="{{ $filters['to']->toDateString() }}" class="form-control form-control-sm"></div>
    @endif
    @if (in_array('status', $f))
        <div class="col-6 col-lg-2"><label class="small-label" for="rStatus">Status</label><select id="rStatus" name="status" class="form-select form-select-sm"><option value="">All except rejected/cancelled</option>@foreach (\App\Models\Order::STATUSES as $k => $v)<option value="{{ $k }}" @selected($filters['status'] === $k)>{{ $v }}</option>@endforeach</select></div>
    @endif
    @if (in_array('retailer', $f))
        <div class="col-6 col-lg-2"><label class="small-label" for="rRet">Retailer</label><select id="rRet" name="retailer" class="form-select form-select-sm"><option value="">All retailers</option>@foreach ($retailers as $r)<option value="{{ $r->id }}" @selected($filters['retailer'] === $r->id)>{{ $r->store_name }}</option>@endforeach</select></div>
    @endif
    @if (in_array('company', $f))
        <div class="col-6 col-lg-2"><label class="small-label" for="rComp">Company</label><select id="rComp" name="company" class="form-select form-select-sm"><option value="">All companies</option>@foreach ($companies as $c)<option value="{{ $c->id }}" @selected($filters['company'] === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    @endif
    @if (in_array('category', $f))
        <div class="col-6 col-lg-2"><label class="small-label" for="rCat">Category</label><select id="rCat" name="category" class="form-select form-select-sm"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($filters['category'] === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    @endif
    <div class="col-12 col-lg-2 d-flex gap-2"><button class="btn btn-primary btn-sm flex-grow-1">Run report</button><a href="{{ route('admin.reports.show', $report['type']) }}" class="btn btn-light btn-sm" title="Reset"><i class="bi bi-x-lg"></i></a></div>
</form>
@endif

@if (! empty($report['note']))<div class="alert alert-light border small py-2"><i class="bi bi-info-circle me-1"></i>{{ $report['note'] }}</div>@endif

@if (! empty($report['chart']) && count($report['rows']))
    <div class="card mb-3"><div class="card-body"><div class="chart-box">
        <canvas data-chart="{{ json_encode(['type' => $report['chart']['type'] ?? 'bar', 'labels' => $report['chart']['labels'], 'data' => $report['chart']['data'], 'label' => $report['chart']['label']]) }}" role="img" aria-label="{{ $report['title'] }} chart"></canvas>
    </div></div></div>
@endif

<div class="card"><div class="table-responsive">
    <table class="table table-hover table-sm align-middle mb-0">
        <thead><tr>@foreach ($report['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($report['rows'] as $row)
            <tr>@foreach ($row as $cell)<td class="small">{{ $cell }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($report['columns']) }}"><x-empty-state icon="bi-bar-chart" message="No data for the selected filters." /></td></tr>
        @endforelse
        </tbody>
        @if (! empty($report['totals']))
            <tfoot class="table-light fw-semibold"><tr>@foreach ($report['totals'] as $t)<td class="small">{{ $t }}</td>@endforeach</tr></tfoot>
        @endif
    </table>
</div></div>
<p class="small text-muted mt-2">{{ count($report['rows']) }} row(s) · generated {{ now()->format('d M Y, h:i A') }}</p>
@endsection
