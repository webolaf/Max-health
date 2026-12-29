{{-- Small POST/PATCH/DELETE form button with optional confirmation modal --}}
@props(['action', 'method' => 'POST', 'confirm' => null, 'confirmTitle' => null, 'confirmButton' => null, 'confirmClass' => 'btn-primary', 'btn' => 'btn-sm btn-outline-secondary', 'title' => null])
<form method="POST" action="{{ $action }}" class="d-inline" @if ($confirm) data-confirm="{{ $confirm }}" data-confirm-class="{{ $confirmClass }}" @endif
    @if ($confirmTitle) data-confirm-title="{{ $confirmTitle }}" @endif @if ($confirmButton) data-confirm-button="{{ $confirmButton }}" @endif>
    @csrf
    @if (strtoupper($method) !== 'POST') @method($method) @endif
    {{ $fields ?? '' }}
    <button type="submit" class="btn {{ $btn }}" @if ($title) title="{{ $title }}" aria-label="{{ $title }}" @endif>{{ $slot }}</button>
</form>
