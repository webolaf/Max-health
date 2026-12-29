@props(['name', 'label', 'checked' => false, 'help' => null])
@php $id = $attributes->get('id', 'sw_'.$name); @endphp
<div class="form-check form-switch mb-2">
    <input type="hidden" name="{{ $name }}" value="0">
    <input class="form-check-input" type="checkbox" role="switch" name="{{ $name }}" id="{{ $id }}" value="1" @checked(old($name, $checked))>
    <label class="form-check-label" for="{{ $id }}">{{ $label }}</label>
    @if ($help)<div class="form-text mt-0">{{ $help }}</div>@endif
</div>
