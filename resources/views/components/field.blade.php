@props([
    'label',
    'for' => null,
    'name' => null,
    'required' => false,
    'help' => null,
])

@php
    $fieldId = $for ?? $name;
    $errorKey = $name ?? $for;
@endphp

<div {{ $attributes->merge(['class' => 'form-field']) }}>
    <label class="form-label" @if ($fieldId) for="{{ $fieldId }}" @endif>
        {{ $label }}
        @if ($required)
            <span class="form-required" aria-hidden="true">*</span>
        @endif
    </label>

    {{ $slot }}

    @if ($help)
        <small class="form-help" @if ($fieldId) id="{{ $fieldId }}-help" @endif>{{ $help }}</small>
    @endif

    @if ($errorKey)
        @error($errorKey)
            <span class="form-error" role="alert">{{ $message }}</span>
        @enderror
    @endif
</div>
