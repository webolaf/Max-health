@props(['icon' => 'bi-inbox', 'message' => 'Nothing to show yet.'])
<div class="empty-state">
    <i class="bi {{ $icon }}" aria-hidden="true"></i>
    <div>{{ $message }}</div>
    @if (trim($slot))<div class="mt-3">{{ $slot }}</div>@endif
</div>
