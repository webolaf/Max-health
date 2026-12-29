@props(['name', 'label', 'required' => true, 'autocomplete' => 'current-password', 'generate' => false, 'help' => null])
@php $id = $attributes->get('id', $name); @endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label {{ $required ? 'required' : '' }}">{{ $label }}</label>
    <div class="input-group has-validation">
        <input type="password" name="{{ $name }}" id="{{ $id }}" class="form-control @error($name) is-invalid @enderror" autocomplete="{{ $autocomplete }}" @required($required) maxlength="255">
        <button class="btn btn-outline-secondary" type="button" data-toggle-password="{{ $id }}" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye"></i></button>
        @if ($generate)
            <button class="btn btn-outline-secondary" type="button" data-generate-password="{{ $id }}" title="Generate a strong password"><i class="bi bi-magic"></i></button>
            <button class="btn btn-outline-secondary" type="button" data-copy="{{ $id }}" title="Copy"><i class="bi bi-clipboard"></i></button>
        @endif
        @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    @if ($help)<div class="form-text">{{ $help }}</div>@endif
</div>
