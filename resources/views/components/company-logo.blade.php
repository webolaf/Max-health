@props(['company', 'size' => 40])
@if ($company->logoUrl())
    <img src="{{ $company->logoUrl() }}" alt="{{ $company->name }}" style="width: {{ $size }}px; height: {{ $size }}px;" class="object-fit-contain rounded bg-white border" loading="lazy">
@else
    <span class="logo-initials rounded" style="width: {{ $size }}px; height: {{ $size }}px; font-size: {{ round($size / 2.8) }}px;" aria-hidden="true">{{ $company->initials() }}</span>
@endif
