<a href="{{ route($prefix.'.notifications.open', $n->id) }}" class="notification-item {{ $n->read_at ? '' : 'unread' }}">
    <span class="n-icon tone-{{ $n->data['color'] ?? 'primary' }}"><i class="bi {{ $n->data['icon'] ?? 'bi-bell' }}"></i></span>
    <span class="min-w-0">
        <span class="d-block fw-semibold small">{{ $n->data['title'] ?? 'Notification' }}</span>
        <span class="d-block small text-muted text-truncate-2">{{ $n->data['message'] ?? '' }}</span>
        <span class="d-block small text-muted mt-1">{{ $n->created_at->diffForHumans() }}</span>
    </span>
    @unless ($n->read_at)<span class="ms-auto"><span class="badge rounded-pill text-bg-primary">&nbsp;</span><span class="visually-hidden">Unread</span></span>@endunless
</a>
