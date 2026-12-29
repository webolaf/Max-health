@props(['src' => null, 'alt' => '', 'icon' => 'bi-capsule', 'class' => 'thumb'])
@if ($src)
    <img src="{{ $src }}" alt="{{ $alt }}" class="{{ $class }}" loading="lazy">
@else
    <span class="{{ $class }} thumb-placeholder" role="img" aria-label="{{ $alt ?: 'No image' }}"><i class="bi {{ $icon }}"></i></span>
@endif
