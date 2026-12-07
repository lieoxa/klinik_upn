@props([
    'name',
    'label',
    'value' => null,
    'type' => 'text',
    'required' => false,
    'help' => null,
    'placeholder' => null,
    'full' => false,
])

@php
    $id = 'f-' . str_replace(['[', ']', '.'], '-', $name);
    $hasError = $errors->has($name);
@endphp

<div @class(['field', 'field--full' => $full])>
    <label class="field__label" for="{{ $id }}">
        {{ $label }}@if ($required) <span aria-hidden="true" style="color: var(--color-danger);">*</span>@endif
    </label>
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        @if ($required) required @endif
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->class(['field__input']) }}
    >
    @if ($hasError)
        <span class="field__error" id="{{ $id }}-error">{{ $errors->first($name) }}</span>
    @elseif ($help)
        <span class="field__help">{{ $help }}</span>
    @endif
</div>
