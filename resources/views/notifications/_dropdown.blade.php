<div class="dropdown-menu dropdown-menu-end p-0 dropdown-notifications shadow">
    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
        <strong class="small">Notifications</strong>
        @if (($unreadNotifications ?? 0) > 0)
            <form method="POST" action="{{ route($prefix.'.notifications.read-all') }}">@csrf
                <button class="btn btn-link btn-sm p-0 text-decoration-none">Mark all read</button>
            </form>
        @endif
    </div>
    <div style="max-height: 360px; overflow-y: auto;">
        @forelse ($recentNotifications ?? [] as $n)
            @include('notifications._item', ['n' => $n])
        @empty
            <div class="p-4 text-center small text-muted">No notifications yet.</div>
        @endforelse
    </div>
    <a href="{{ route($prefix.'.notifications.index') }}" class="d-block text-center small py-2 border-top text-decoration-none">View all</a>
</div>
