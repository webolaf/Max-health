@extends('layouts.admin')
@section('title', 'Audit Logs')
@section('content')
<x-page-header title="Audit Logs" subtitle="Read-only record of administrative actions." :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Audit Logs' => null]" />
<form class="filter-bar row g-2" method="get">
    <div class="col-6 col-lg-3"><select name="module" class="form-select form-select-sm" aria-label="Module"><option value="">All modules</option>@foreach ($modules as $m)<option @selected(request('module') === $m)>{{ $m }}</option>@endforeach</select></div>
    <div class="col-6 col-lg-3"><select name="action" class="form-select form-select-sm" aria-label="Action"><option value="">All actions</option>@foreach ($actions as $a)<option @selected(request('action') === $a)>{{ $a }}</option>@endforeach</select></div>
    <div class="col-6 col-lg-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm" aria-label="From"></div>
    <div class="col-6 col-lg-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm" aria-label="To"></div>
    <div class="col-lg-2 d-flex gap-2"><button class="btn btn-primary btn-sm flex-grow-1">Filter</button><a href="{{ route('admin.audit-logs.index') }}" class="btn btn-light btn-sm" title="Clear"><i class="bi bi-x-lg"></i></a></div>
</form>
<div class="card"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th>When</th><th>User</th><th>Module</th><th>Action</th><th>Record</th><th>IP</th><th></th></tr></thead>
        <tbody>
        @forelse ($logs as $log)
            <tr class="small">
                <td class="text-nowrap">{{ fmt_datetime($log->created_at) }}</td>
                <td>{{ $log->user?->name ?? 'System' }}</td>
                <td><span class="badge badge-soft-secondary">{{ $log->module }}</span></td>
                <td>{{ str_replace('_', ' ', $log->action) }}</td>
                <td>{{ $log->record_id ?? '—' }}</td>
                <td>{{ $log->ip_address }}</td>
                <td class="text-end"><a href="{{ route('admin.audit-logs.show', $log) }}" class="btn btn-sm btn-outline-secondary">Details</a></td>
            </tr>
        @empty
            <tr><td colspan="7"><x-empty-state icon="bi-journal-text" message="No audit entries." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div></div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
