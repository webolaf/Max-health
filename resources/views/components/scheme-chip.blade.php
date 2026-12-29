@props(['scheme' => null, 'text' => null])
@if ($scheme)
    <span class="scheme-chip" title="{{ $scheme->title }}{{ $scheme->ends_at ? ' — until '.fmt_date($scheme->ends_at) : '' }}"><i class="bi bi-gift"></i>{{ $scheme->label() }}</span>
@elseif ($text)
    <span class="scheme-chip"><i class="bi bi-gift"></i>{{ $text }}</span>
@endif
