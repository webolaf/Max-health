@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'required' => false, 'help' => null, 'col' => null, 'prefix' => null])
@php
    $id = $attributes->get('id', str_replace(['[', ']', '.'], '_', $name));
    $dotName = str_replace(['[', ']'], ['.', ''], $name);
    $val = in_array($type, ['password', 'file'], true) ? null : old($dotName, $value);
    $classes = 'form-control'.($errors->has($dotName) ? ' is-invalid' : '');
@endphp
<div class="{{ $col ?? 'mb-3' }}">
    @if ($label)<label for="{{ $id }}" class="form-label {{ $required ? 'required' : '' }}">{{ $label }}</label>@endif
    <div class="{{ $prefix ? 'input-group has-validation' : '' }}">
        @if ($prefix)<span class="input-group-text">{{ $prefix }}</span>@endif
        @if ($type === 'textarea')
            <textarea name="{{ $name }}" id="{{ $id }}" {{ $attributes->except('id')->merge(['class' => $classes, 'rows' => 3]) }} @required($required)>{{ $val }}</textarea>
        @else
            <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" @if (! is_null($val)) value="{{ $val instanceof \DateTimeInterface ? $val->format('Y-m-d') : $val }}" @endif
                {{ $attributes->except('id')->merge(['class' => $classes]) }} @required($required)>
        @endif
        @error($dotName)<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    @if ($help)<div class="form-text">{{ $help }}</div>@endif
</div>
