@extends('layouts.admin')
@section('title', 'Audit Entry')
@section('content')
<x-page-header title="Audit entry #{{ $log->id }}" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Audit Logs' => route('admin.audit-logs.index'), '#'.$log->id => null]" />
<div class="card mb-3"><div class="card-body">
    <dl class="dl-grid">
        <dt>When</dt><dd>{{ fmt_datetime($log->created_at) }}</dd>
        <dt>User</dt><dd>{{ $log->user?->name ?? 'System' }} {{ $log->user ? '('.$log->user->username.')' : '' }}</dd>
        <dt>Module / action</dt><dd>{{ $log->module }} / {{ $log->action }}</dd>
        <dt>Record ID</dt><dd>{{ $log->record_id ?? '—' }}</dd>
        <dt>IP address</dt><dd>{{ $log->ip_address }}</dd>
        <dt>User agent</dt><dd class="small text-muted">{{ $log->user_agent }}</dd>
    </dl>
</div></div>
<div class="row g-3">
    <div class="col-lg-6"><div class="card"><div class="card-header">Previous data</div><div class="card-body"><pre class="small mb-0 text-wrap">{{ $log->old_values ? json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '—' }}</pre></div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header">Updated data</div><div class="card-body"><pre class="small mb-0 text-wrap">{{ $log->new_values ? json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '—' }}</pre></div></div></div>
</div>
@endsection
