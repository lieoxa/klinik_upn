@props([
    'href' => '/',
    'variant' => 'light',
    'size' => 'lg',
    'title' => 'Klinik UPN "Veteran"',
    'subtitle' => 'Jawa Timur',
])

<a href="{{ $href }}" {{ $attributes->class(['brand', 'brand--dark' => $variant === 'dark', 'brand--sm' => $size === 'sm']) }}>
    <span class="brand__mark">
        <img
            src="{{ asset('images/logo-klinik.svg') }}"
            alt="Logo Klinik UPN &quot;Veteran&quot; Jawa Timur"
            width="44"
            height="44"
            decoding="async"
        >
    </span>
    <span class="brand__text">
        <span class="brand__title">{{ $title }}</span>
        @if ($subtitle)
            <span class="brand__subtitle">{{ $subtitle }}</span>
        @endif
    </span>
</a>
