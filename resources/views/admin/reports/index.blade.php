@extends('layouts.admin')
@section('title', 'Reports')
@section('content')
<x-page-header title="Reports & Analytics" subtitle="Ordering reports only. No revenue, payment or accounting figures." :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Reports' => null]" />
<div class="row g-3">
    @foreach ($reports as $key => [$title, $description, $icon])
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('admin.reports.show', $key) }}" class="card stat-card">
                <span class="stat-icon tone-primary"><i class="bi {{ $icon }}"></i></span>
                <span class="min-w-0"><span class="d-block fw-semibold">{{ $title }}</span><span class="label d-block">{{ $description }}</span></span>
            </a>
        </div>
    @endforeach
</div>
@endsection
