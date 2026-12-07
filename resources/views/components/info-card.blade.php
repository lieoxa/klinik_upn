@props(['info'])

<article class="info-card">
    <span class="info-card__icon"><x-icon :name="$info['icon']" :size="18" /></span>
    <div>
        <h3 class="info-card__title">{{ $info['title'] }}</h3>
        <p class="info-card__text">
            @foreach ($info['lines'] as $line)
                {{ $line }}@if (! $loop->last)<br>@endif
            @endforeach
        </p>
    </div>
</article>
