@extends('layouts.admin')
@section('title', 'Announcements')
@section('content')
<x-page-header title="Announcements" subtitle="In-app messages to retailers. They appear under the bell on the retailer portal." :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Announcements' => null]">
    <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-send me-1"></i>New announcement</a>
</x-page-header>
@if ($scheduled->isNotEmpty())
<div class="card mb-3"><div class="card-header d-flex align-items-center gap-2"><i class="bi bi-calendar-check text-primary"></i>Scheduled <span class="badge text-bg-primary rounded-pill">{{ $scheduled->count() }}</span></div>
    @unless ($schedulerRunning)
        <div class="alert alert-warning small rounded-0 mb-0 border-0 border-bottom"><i class="bi bi-exclamation-triangle me-1"></i>The task scheduler has not run in the last few minutes, so scheduled announcements will not go out until it is running (<code>php artisan schedule:work</code>, or the cron entry on the server). You can also send one now.</div>
    @endunless
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Announcement</th><th>Send to</th><th>Sends on</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @foreach ($scheduled as $a)
            <tr>
                <td class="min-w-0">
                    <a href="{{ route('admin.announcements.show', $a) }}" class="fw-semibold text-decoration-none d-block text-truncate" style="max-width:420px"><i class="bi {{ $a->icon }} me-1 text-success"></i>{{ $a->title }}</a>
                    <div class="small text-muted text-truncate" style="max-width:420px">{{ $a->message }}</div>
                </td>
                <td class="small">{{ $a->audienceLabel() }}</td>
                <td class="small text-nowrap">{{ fmt_datetime($a->scheduled_for) }}<div class="text-muted">{{ $a->scheduled_for->isPast() ? 'Due now' : 'in '.$a->scheduled_for->diffForHumans(null, \Carbon\CarbonInterface::DIFF_ABSOLUTE, false, 2) }} · {{ $a->sender?->name }}</div></td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('admin.announcements.edit', $a) }}" class="btn btn-sm btn-outline-secondary" title="Edit" aria-label="Edit"><i class="bi bi-pencil"></i></a>
                    <x-action-form :action="route('admin.announcements.send', $a)" :confirm="'Send this announcement now instead of on '.fmt_datetime($a->scheduled_for).'? It cannot be edited or recalled after sending.'" confirm-title="Send now" confirm-button="Send now" btn="btn-sm btn-outline-primary" title="Send now"><i class="bi bi-send"></i></x-action-form>
                    <x-action-form :action="route('admin.announcements.cancel', $a)" confirm="Cancel this scheduled announcement? It will not be sent." confirm-title="Cancel announcement" confirm-button="Cancel announcement" confirm-class="btn-danger" btn="btn-sm btn-outline-danger" title="Cancel"><i class="bi bi-x-circle"></i></x-action-form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div>
@endif
<form class="filter-bar row g-2" method="get">
    <div class="col-md-6"><input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search title or message" aria-label="Search"></div>
    <div class="col-md-3"><select name="type" class="form-select form-select-sm" data-autosubmit aria-label="Type"><option value="">All announcements</option><option value="manual" @selected(request('type') === 'manual')>Written by admin</option><option value="automatic" @selected(request('type') === 'automatic')>Automatic (new products / schemes)</option></select></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary btn-sm flex-grow-1">Filter</button><a href="{{ route('admin.announcements.index') }}" class="btn btn-light btn-sm" title="Clear" aria-label="Clear filters"><i class="bi bi-x-lg"></i></a></div>
</form>
<div class="card"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Announcement</th><th>Sent to</th><th class="text-end">Recipients</th><th style="width:170px">Read</th><th>Sent</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse ($announcements as $a)
            @php $r = $read[$a->id] ?? 0; $pct = $a->recipients ? (int) round($r * 100 / $a->recipients) : 0; @endphp
            <tr @class(['text-muted' => $a->isCancelled()])>
                <td class="min-w-0">
                    <a href="{{ route('admin.announcements.show', $a) }}" class="fw-semibold text-decoration-none d-block text-truncate" style="max-width:420px"><i class="bi {{ $a->icon }} me-1 text-success"></i>{{ $a->title }}</a>
                    <div class="small text-muted text-truncate" style="max-width:420px">{{ $a->message }}</div>
                </td>
                <td class="small">{{ $a->audienceLabel() }}</td>
                @if ($a->isCancelled())
                <td class="text-end">–</td>
                <td><span class="badge text-bg-secondary">Cancelled</span></td>
                <td class="small text-nowrap">Was due {{ fmt_datetime($a->scheduled_for) }}<div>Cancelled {{ fmt_datetime($a->cancelled_at) }}</div></td>
                @else
                <td class="text-end">{{ $a->recipients }}</td>
                <td>
                    <div class="d-flex align-items-center gap-2 small"><div class="progress flex-grow-1" style="height:6px" role="progressbar" aria-label="Read by {{ $pct }}%" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-success" style="width: {{ $pct }}%"></div></div><span class="text-nowrap">{{ $r }}/{{ $a->recipients }}</span></div>
                </td>
                <td class="small text-nowrap">{{ fmt_datetime($a->sent_at) }}<div class="text-muted">{{ $a->sender?->name ?? 'Automatic' }}@if ($a->scheduled_for) · <i class="bi bi-calendar-check" title="Scheduled"></i> scheduled @endif</div></td>
                @endif
                <td class="text-end text-nowrap">
                    <a href="{{ route('admin.announcements.show', $a) }}" class="btn btn-sm btn-outline-secondary" title="View read receipts" aria-label="View read receipts"><i class="bi bi-eye"></i></a>
                    <a href="{{ route('admin.announcements.create', ['copy' => $a->id]) }}" class="btn btn-sm btn-outline-secondary" title="Send again" aria-label="Send again"><i class="bi bi-arrow-repeat"></i></a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty-state icon="bi-megaphone" message="No announcements sent yet." /></td></tr>
        @endforelse
        </tbody>
    </table>
</div></div>
<div class="mt-3">{{ $announcements->links() }}</div>
@endsection
