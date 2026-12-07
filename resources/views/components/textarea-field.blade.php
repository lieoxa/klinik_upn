@props([
    'name',
    'label',
    'value' => null,
    'required' => false,
    'help' => null,
    'rows' => 3,
    'placeholder' => null,
    'full' => true,
])

@php
    $id = 'f-' . str_replace(['[', ']', '.'], '-', $name);
    $hasError = $errors->has($name);
@endphp

<div @class(['field', 'field--full' => $full])>
    <label class="field__label" for="{{ $id }}">
        {{ $label }}@if ($required) <span aria-hidden="true" style="color: var(--color-danger);">*</span>@endif
    </label>
    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($required) required @endif
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->class(['field__input']) }}
    >{{ old($name, $value) }}</textarea>
    @if ($hasError)
        <span class="field__error" id="{{ $id }}-error">{{ $errors->first($name) }}</span>
    @elseif ($help)
        <span class="field__help">{{ $help }}</span>
    @endif
</div>
