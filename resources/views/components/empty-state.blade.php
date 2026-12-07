@props(['message' => 'Belum ada data.', 'title' => null, 'icon' => 'list-ordered'])

<section {{ $attributes->merge(['class' => 'empty-state']) }}>
    <span class="empty-state__icon"><x-icon :name="$icon" :size="20" /></span>
    <div>
        @if ($title)
            <h2 class="empty-state__title">{{ $title }}</h2>
        @endif
        <p class="empty-state__text">{{ $message }}</p>
    </div>
    @isset($action)
        {{ $action }}
    @endisset
</section>
