@extends($layout)
@section('title', 'Notifications')
@section('content')
@if ($prefix === 'retailer')<div class="container-xl">@endif
<x-page-header title="Notifications" :breadcrumbs="['Home' => route($prefix.'.dashboard'), 'Notifications' => null]">
    <form method="POST" action="{{ route($prefix.'.notifications.read-all') }}">@csrf
        <button class="btn btn-outline-primary btn-sm"><i class="bi bi-check2-all me-1"></i>Mark all as read</button>
    </form>
</x-page-header>
<ul class="nav nav-pills mb-3 small">
    <li class="nav-item"><a class="nav-link {{ $filter !== 'unread' ? 'active' : '' }}" href="{{ route($prefix.'.notifications.index') }}">All</a></li>
    <li class="nav-item"><a class="nav-link {{ $filter === 'unread' ? 'active' : '' }}" href="{{ route($prefix.'.notifications.index', ['filter' => 'unread']) }}">Unread</a></li>
</ul>
<div class="card">
    @forelse ($notifications as $n)
        @include('notifications._item', ['n' => $n])
    @empty
        <x-empty-state icon="bi-bell-slash" message="You have no notifications." />
    @endforelse
</div>
<div class="mt-3">{{ $notifications->links() }}</div>
@if ($prefix === 'retailer')</div>@endif
@endsection
