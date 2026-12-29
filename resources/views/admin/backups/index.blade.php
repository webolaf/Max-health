@extends('layouts.admin')
@section('title', 'Database Backups')
@section('content')
<x-page-header title="Database Backups" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Backups' => null]">
    <form method="POST" action="{{ route('admin.backups.store') }}">@csrf<button class="btn btn-primary btn-sm"><i class="bi bi-database-add me-1"></i>Create backup now</button></form>
</x-page-header>
<div class="row g-3">
    <div class="col-xl-8">
        <div class="card"><div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>File</th><th>Created</th><th>Size</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @forelse ($backups as $b)
                    <tr>
                        <td class="small"><i class="bi bi-file-zip me-1 text-muted"></i>{{ $b['name'] }}</td>
                        <td class="small">{{ $b['created']->timezone(config('app.timezone'))->format('d M Y, h:i A') }}</td>
                        <td class="small">{{ number_format($b['size'] / 1024, 1) }} KB</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.backups.download', $b['name']) }}" class="btn btn-sm btn-outline-secondary" title="Download" aria-label="Download"><i class="bi bi-download"></i></a>
                            <x-action-form :action="route('admin.backups.destroy', $b['name'])" method="DELETE" title="Delete" btn="btn-sm btn-outline-danger" confirm="Delete this backup file permanently?" confirm-class="btn-danger" confirm-button="Delete"><i class="bi bi-trash"></i></x-action-form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-empty-state icon="bi-database" message="No backups yet. Create one now or let the daily schedule run." /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div></div>
    </div>
    <div class="col-xl-4">
        <div class="card"><div class="card-header">Backup policy</div><div class="card-body small">
            <ul class="ps-3 mb-3">
                <li>Automatic daily backup at 02:00 IST (requires the Laravel scheduler).</li>
                <li>Backups older than <strong>{{ $retention }} days</strong> are removed automatically.</li>
                <li>Files are stored outside the public web folder in <code>storage/app/private/backups</code> and can be downloaded only by a Super Admin.</li>
                <li>Every backup, download and deletion is written to the audit log.</li>
            </ul>
            <div class="alert alert-warning small mb-0"><i class="bi bi-exclamation-triangle me-1"></i><strong>Restoring</strong> is a controlled server procedure (see README → Backup &amp; Recovery). There is deliberately no web upload for restoring a database.</div>
        </div></div>
    </div>
</div>
@endsection
