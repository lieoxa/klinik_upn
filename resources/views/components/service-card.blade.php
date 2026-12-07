@props(['item'])

@php
    $linked = ! empty($item['route']) && Route::has($item['route']);
    $tag = $linked ? 'a' : 'div';
    $href = $linked ? route($item['route']) : null;
    $muted = ! $linked;
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif @class(['service-card', 'service-card--muted' => $muted])>
    <div class="service-card__body">
        <div class="service-card__top">
            <span class="service-card__icon"><x-icon :name="$item['icon']" :size="20" /></span>
            <span class="service-card__tags">
                @foreach ($item['tags'] as $t)
                    <span @class(['tag', 'tag--live' => $t['type'] === 'live', 'tag--warning' => $t['type'] === 'warning'])>
                        @if ($t['type'] === 'live')<span class="tag__dot"></span>@endif
                        {{ $t['label'] }}
                    </span>
                @endforeach
            </span>
        </div>
        <h3 class="service-card__title">{{ $item['title'] }}</h3>
        <p class="service-card__text">{{ $item['text'] }}</p>
    </div>
    <div class="service-card__footer">
        <span class="service-card__meta"><x-icon :name="$item['meta_icon']" :size="14" /> {{ $item['meta'] }}</span>
        <span class="service-card__cta">
            {{ $item['cta'] }}
            @if ($linked)<x-icon name="arrow-right-sm" :size="14" />@endif
        </span>
    </div>
</{{ $tag }}>
