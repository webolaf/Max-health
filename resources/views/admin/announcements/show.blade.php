@extends('layouts.admin')
@section('title', $announcement->title)
@section('content')
@php $pct = $announcement->recipients ? (int) round($readCount * 100 / $announcement->recipients) : 0; @endphp
<x-page-header :title="$announcement->title" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Announcements' => route('admin.announcements.index'), 'Details' => null]">
    @if ($announcement->isScheduled())
        <a href="{{ route('admin.announcements.edit', $announcement) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
        <x-action-form :action="route('admin.announcements.send', $announcement)" :confirm="'Send this announcement now instead of on '.fmt_datetime($announcement->scheduled_for).'? It cannot be edited or recalled after sending.'" confirm-title="Send now" confirm-button="Send now" btn="btn-sm btn-primary"><i class="bi bi-send me-1"></i>Send now</x-action-form>
        <x-action-form :action="route('admin.announcements.cancel', $announcement)" confirm="Cancel this scheduled announcement? It will not be sent." confirm-title="Cancel announcement" confirm-button="Cancel announcement" confirm-class="btn-danger" btn="btn-sm btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Cancel</x-action-form>
    @else
        <a href="{{ route('admin.announcements.create', ['copy' => $announcement->id]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-repeat me-1"></i>Send again</a>
    @endif
</x-page-header>
@if ($announcement->isScheduled())
    <div class="alert alert-info d-flex gap-2"><i class="bi bi-calendar-check"></i><div>Scheduled for <strong>{{ fmt_datetime($announcement->scheduled_for) }}</strong>{{ $announcement->scheduled_for->isPast() ? ' (due now)' : '' }}. {{ $matching }} active retailer(s) currently match the audience. Nothing has been sent yet: you can still edit or cancel it.
        @unless ($schedulerRunning)<div class="mt-1 small text-danger"><i class="bi bi-exclamation-triangle"></i> The task scheduler has not run in the last few minutes, so this will not go out until it is running (<code>php artisan schedule:work</code>, or the cron entry on the server). You can also send it now.</div>@endunless
    </div></div>
@elseif ($announcement->isCancelled())
    <div class="alert alert-secondary"><i class="bi bi-x-circle me-1"></i>Cancelled on {{ fmt_datetime($announcement->cancelled_at) }}. It was due on {{ fmt_datetime($announcement->scheduled_for) }} and was never sent.</div>
@endif
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3"><div class="card-body">
            <div class="d-flex gap-3">
                <span class="n-icon tone-success fs-5"><i class="bi {{ $announcement->icon }}"></i></span>
                <div class="min-w-0">
                    <div class="small text-muted">{{ \App\Models\Announcement::ICONS[$announcement->icon] ?? 'Announcement' }}</div>
                    <p class="mb-2" style="white-space:pre-line">{{ $announcement->message }}</p>
                    @if ($announcement->url)<div class="small"><i class="bi bi-link-45deg"></i> Opens <code>{{ $announcement->url }}</code></div>@endif
                </div>
            </div>
        </div></div>
        <div class="card"><div class="card-body">
            <dl class="dl-grid mb-0">
                @if ($announcement->sent_at)
                <dt>Sent</dt><dd>{{ fmt_datetime($announcement->sent_at) }}@if ($announcement->scheduled_for) <span class="small text-muted">(scheduled for {{ fmt_datetime($announcement->scheduled_for) }})</span>@endif</dd>
                @else
                <dt>Scheduled for</dt><dd>{{ fmt_datetime($announcement->scheduled_for) }}</dd>
                @endif
                <dt>{{ $announcement->sent_at ? 'Sent by' : 'Scheduled by' }}</dt><dd>{{ $announcement->sender?->name ?? 'Automatic (new product / scheme)' }}</dd>
                <dt>Audience</dt><dd>{{ $announcement->audienceLabel() }}</dd>
                @if ($announcement->sent_at)
                <dt>Recipients</dt><dd>{{ $announcement->recipients }}</dd>
                <dt>Read</dt><dd>{{ $readCount }} of {{ $announcement->recipients }} ({{ $pct }}%)
                    <div class="progress mt-1" style="height:6px" role="progressbar" aria-label="Read by {{ $pct }}%" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-success" style="width: {{ $pct }}%"></div></div></dd>
                @endif
            </dl>
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card"><div class="card-header">Read receipts</div><div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Retailer</th><th>Town</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($deliveries as $d)
                    <tr>
                        <td><a href="{{ route('admin.retailers.show', $d->retailer_id) }}" class="text-decoration-none">{{ $d->store_name }}</a> <span class="small text-muted">{{ $d->retailer_code }}</span></td>
                        <td class="small">{{ $d->city }}</td>
                        <td class="small">@if ($d->read_at)<span class="text-success"><i class="bi bi-check2-all"></i> Read {{ fmt_datetime(\Illuminate\Support\Carbon::parse($d->read_at)) }}</span>@else<span class="text-muted"><i class="bi bi-envelope"></i> Not read yet</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="3"><x-empty-state icon="bi-people" :message="$announcement->sent_at ? 'No recipients.' : 'Read receipts appear here once it has been sent.'" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div></div>
        <div class="mt-3">{{ $deliveries->links() }}</div>
    </div>
</div>
@endsection
