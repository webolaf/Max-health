@extends('layouts.admin')
@php
    $editing = $announcement !== null;
    $src = $announcement ?? $copy;
    $targets = (array) ($announcement?->audience_targets ?? []);
    $audience = old('audience', $announcement?->audience ?? 'all');
    $oldIds = array_map('intval', (array) old('retailer_ids', $audience === 'selected' ? $targets : []));
    $oldCities = (array) old('cities', $audience === 'city' ? $targets : []);
    $link = $announcement?->link ?? 'none';
    $linkId = fn (string $type) => $link === $type ? $announcement?->link_id : null;
    $sendMode = old('send_mode', $editing ? 'later' : 'now');
    $when = ($announcement?->scheduled_for ?? now()->addDay()->setTime(9, 0))->format('Y-m-d\TH:i');
@endphp
@section('title', $editing ? 'Edit Scheduled Announcement' : 'New Announcement')
@section('content')
<x-page-header :title="$editing ? 'Edit scheduled announcement' : 'New announcement'"
    subtitle="Delivered as an in-app notification. Once sent, an announcement cannot be edited or recalled."
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Announcements' => route('admin.announcements.index'), ($editing ? 'Edit' : 'New') => null]" />
<form method="POST" action="{{ $editing ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}" class="row g-3" novalidate data-announce-form
    data-confirm="Please check the message and audience. Once sent, an announcement cannot be edited or recalled." data-confirm-title="Send or schedule announcement" data-confirm-button="Continue">
    @csrf
    @if ($editing) @method('PUT') @endif
    <div class="col-xl-8">
        <div class="card mb-3"><div class="card-header">Message</div><div class="card-body row">
            <div class="col-md-8"><x-input name="title" label="Title" :value="$src?->title" required maxlength="120" data-preview-source="title" /></div>
            <div class="col-md-4"><x-select name="icon" label="Type" :options="\App\Models\Announcement::ICONS" :value="$src?->icon ?? 'bi-megaphone'" required data-preview-source="icon" /></div>
            <div class="col-12"><x-input name="message" type="textarea" label="Message" :value="$src?->message" required rows="4" maxlength="1000" data-preview-source="message" help="Up to 1,000 characters. Plain text only." /></div>
            <div class="col-md-4"><x-select name="link" label="Opens when tapped" :options="\App\Models\Announcement::LINKS" :value="$link" required help="Only pages inside the portal." /></div>
            <div class="col-md-8">
                <div data-show-when="link=product"><x-select name="link_id" id="linkProduct" label="Product" :value="$linkId('product')" :options="$products->mapWithKeys(fn ($p) => [$p->id => $p->name.' · '.$p->pack_size])" placeholder="Select product" /></div>
                <div data-show-when="link=company"><x-select name="link_id" id="linkCompany" label="Company" :value="$linkId('company')" :options="$companies->pluck('name', 'id')" placeholder="Select company" /></div>
                <div data-show-when="link=category"><x-select name="link_id" id="linkCategory" label="Category" :value="$linkId('category')" :options="$categories->pluck('name', 'id')" placeholder="Select category" /></div>
            </div>
        </div></div>

        <div class="card mb-3"><div class="card-header">Send to</div><div class="card-body">
            <fieldset>
                <legend class="visually-hidden">Audience</legend>
                @foreach (\App\Models\Announcement::AUDIENCES as $key => $label)
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="audience" id="aud_{{ $key }}" value="{{ $key }}" @checked($audience === $key)>
                        <label class="form-check-label" for="aud_{{ $key }}">{{ $label }}@if ($key === 'all') ({{ $retailers->count() }})@endif</label>
                    </div>
                @endforeach
            </fieldset>
            @error('audience')<div class="text-danger small mt-1">{{ $message }}</div>@enderror

            <div data-show-when="audience=city" class="mt-3">
                <div class="small text-muted mb-2">Active retailers in the ticked towns receive it.</div>
                <div class="row row-cols-2 row-cols-md-4 g-1">
                    @foreach ($cities as $city)
                        @php $n = $retailers->where('city', $city)->count(); @endphp
                        <div class="col"><div class="form-check"><input class="form-check-input" type="checkbox" name="cities[]" value="{{ $city }}" id="city_{{ $loop->index }}" @checked(in_array($city, $oldCities, true))><label class="form-check-label small" for="city_{{ $loop->index }}">{{ $city }} <span class="text-muted">({{ $n }})</span></label></div></div>
                    @endforeach
                </div>
                @error('cities')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

            <div data-show-when="audience=selected" class="mt-3">
                <div class="small text-muted mb-2">Only active retailer accounts are listed.</div>
                <div class="border rounded p-2" style="max-height:260px;overflow-y:auto">
                    @foreach ($retailers as $r)
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="retailer_ids[]" value="{{ $r->id }}" id="ret_{{ $r->id }}" @checked(in_array($r->id, $oldIds, true))><label class="form-check-label small" for="ret_{{ $r->id }}">{{ $r->store_name }} <span class="text-muted">· {{ $r->retailer_code }} · {{ $r->city }}</span></label></div>
                    @endforeach
                </div>
                @error('retailer_ids')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                @error('retailer_ids.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
        </div></div>

        <div class="card"><div class="card-header">When</div><div class="card-body">
            <fieldset>
                <legend class="visually-hidden">When to send</legend>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="send_mode" id="mode_now" value="now" @checked($sendMode === 'now')>
                    <label class="form-check-label" for="mode_now">Send now</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="send_mode" id="mode_later" value="later" @checked($sendMode === 'later')>
                    <label class="form-check-label" for="mode_later">Schedule for later</label>
                </div>
            </fieldset>
            <div data-show-when="send_mode=later" class="row mt-3">
                <div class="col-md-6">
                    <x-input type="datetime-local" name="scheduled_for" label="Send on" :value="$when" required
                        min="{{ now()->addMinute()->format('Y-m-d\TH:i') }}" max="{{ now()->addDays(\App\Models\Announcement::MAX_SCHEDULE_DAYS)->format('Y-m-d\TH:i') }}"
                        help="Indian Standard Time. Up to {{ \App\Models\Announcement::MAX_SCHEDULE_DAYS }} days ahead. Recipients are worked out at that time, so newly added retailers are included." />
                </div>
                <div class="col-md-6">
                    @unless ($schedulerRunning)
                        <div class="alert alert-warning small mb-0"><i class="bi bi-exclamation-triangle me-1"></i>The task scheduler has not run in the last few minutes. Scheduled announcements go out only while it is running (<code>php artisan schedule:work</code>, or the cron entry on the server).</div>
                    @endunless
                </div>
            </div>
        </div></div>
    </div>

    <div class="col-xl-4">
        <div class="card position-sticky" style="top:1rem"><div class="card-header">Preview</div><div class="card-body">
            <div class="small text-muted mb-2">How retailers see it under the bell:</div>
            <div class="notification-item unread border rounded" aria-live="polite">
                <span class="n-icon tone-success"><i class="bi bi-megaphone" data-preview="icon"></i></span>
                <span class="min-w-0">
                    <span class="d-block fw-semibold small" data-preview="title">Announcement title</span>
                    <span class="d-block small text-muted text-truncate-2" data-preview="message">Your message appears here.</span>
                    <span class="d-block small text-muted mt-1">just now</span>
                </span>
            </div>
            <div class="small text-muted mt-2"><span data-preview-count="message">0</span>/1000 characters</div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-end gap-2">
            <a href="{{ $editing ? route('admin.announcements.show', $announcement) : route('admin.announcements.index') }}" class="btn btn-light">Cancel</a>
            <span data-show-when="send_mode=now"><button class="btn btn-primary"><i class="bi bi-send me-1"></i>Send now</button></span>
            <span data-show-when="send_mode=later"><button class="btn btn-primary"><i class="bi bi-calendar-check me-1"></i>{{ $editing ? 'Save schedule' : 'Schedule' }}</button></span>
        </div></div>
    </div>
</form>
@endsection
