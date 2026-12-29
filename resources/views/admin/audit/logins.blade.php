@extends('layouts.admin')
@section('title', 'Login Activity')
@section('content')
<x-page-header title="Login Activity" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Login Activity' => null]" />
<form class="filter-bar row g-2" method="get">
    <div class="col-lg-4"><input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Username or IP address" aria-label="Search"></div>
    <div class="col-6 col-lg-3"><select name="portal" class="form-select form-select-sm" data-autosubmit aria-label="Portal"><option value="">Both portals</option><option value="admin" @selected(request('portal') === 'admin')>Admin</option><option value="retailer" @selected(request('portal') === 'retailer')>Retailer</option></select></div>
    <div class="col-6 col-lg-3"><select name="event" class="form-select form-select-sm" data-autosubmit aria-label="Event"><option value="">All events</option>@foreach (['success', 'failed', 'locked', 'inactive', 'throttled', 'logout', '2fa_success', '2fa_failed'] as $e)<option value="{{ $e }}" @selected(request('event') === $e)>{{ str_replace('_', ' ', $e) }}</option>@endforeach</select></div>
    <div class="col-lg-2 d-flex gap-2"><button class="btn btn-primary btn-sm flex-grow-1">Filter</button><a href="{{ route('admin.login-logs.index') }}" class="btn btn-light btn-sm" title="Clear"><i class="bi bi-x-lg"></i></a></div>
</form>
<div class="card"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th>When</th><th>Username</th><th>Portal</th><th>Event</th><th>IP</th><th>Device</th></tr></thead>
        <tbody>
        @forelse ($logs as $log)
            @php $tone = in_array($log->event, ['success', '2fa_success']) ? 'success' : (in_array($log->event, ['logout']) ? 'secondary' : 'danger'); @endphp
            <tr class="small">
                <td class="text-nowrap">{{ fmt_datetime($log->created_at) }}</td>
                <td>{{ $log->username }}</td>
                <td>{{ ucfirst($log->portal) }}</td>
                <td><span class="badge badge-soft-{{ $tone }}">{{ str_replace('_', ' ', $log->event) }}</span></td>
                <td>{{ $log->ip_address }}</td>
                <td class="text-muted text-truncate" style="max-width:260px">{{ $log->user_agent }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty-state icon="bi-person-lines-fill" message="No login activity recorded." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div></div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
