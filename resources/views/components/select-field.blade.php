@props([
    'name',
    'label',
    'options' => [],
    'value' => null,
    'required' => false,
    'help' => null,
    'placeholder' => '— Pilih —',
    'full' => false,
])

@php
    $id = 'f-' . str_replace(['[', ']', '.'], '-', $name);
    $hasError = $errors->has($name);
    $selected = old($name, $value);
@endphp

<div @class(['field', 'field--full' => $full])>
    <label class="field__label" for="{{ $id }}">
        {{ $label }}@if ($required) <span aria-hidden="true" style="color: var(--color-danger);">*</span>@endif
    </label>
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($required) required @endif
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->class(['field__input']) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        {{-- $options: [value => label] atau daftar ['value' => ..., 'label' => ...] --}}
        @foreach ($options as $key => $option)
            @php
                $optValue = is_array($option) ? $option['value'] : $key;
                $optLabel = is_array($option) ? $option['label'] : $option;
            @endphp
            <option value="{{ $optValue }}" @selected((string) $selected === (string) $optValue)>{{ $optLabel }}</option>
        @endforeach
    </select>
    @if ($hasError)
        <span class="field__error" id="{{ $id }}-error">{{ $errors->first($name) }}</span>
    @elseif ($help)
        <span class="field__help">{{ $help }}</span>
    @endif
</div>
