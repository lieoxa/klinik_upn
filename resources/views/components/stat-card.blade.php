@props(['label', 'value', 'icon', 'tone' => 'green'])

<article class="stat-card">
    <div class="stat-card__top">
        <p class="stat-card__label">{{ $label }}</p>
        <span class="stat-card__icon stat-card__icon--{{ $tone }}"><x-icon :name="$icon" :size="16" /></span>
    </div>
    <p class="stat-card__value">{{ $value }}</p>
</article>
