@props([
    'title',
    'subtitle' => null,
    'eyebrow' => null,
    'meta' => null,
])

<header {{ $attributes->merge(['class' => 'page-head']) }}>
    <div class="page-head__main">
        @if ($meta)
            <div class="page-head__meta">
                {{ $meta }}
            </div>
        @endif
        @if ($eyebrow)
            <p class="page-head__date">{{ $eyebrow }}</p>
        @endif
        <h1 class="page-head__title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="page-head__text">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="page-head__actions">
            {{ $actions }}
        </div>
    @endisset
</header>
