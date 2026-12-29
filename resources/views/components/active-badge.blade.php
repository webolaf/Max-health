@props(['active', 'on' => 'Active', 'off' => 'Inactive'])
<span class="badge badge-status {{ $active ? 'badge-soft-success' : 'badge-soft-secondary' }}">{{ $active ? $on : $off }}</span>
