@props(['doctor', 'open' => true])

<li class="doctor-row">
    <span class="doctor-row__avatar">{{ $doctor['initials'] }}</span>
    <div class="doctor-row__info">
        <p class="doctor-row__name">{{ $doctor['name'] }}</p>
        <p class="doctor-row__meta">{{ $doctor['place'] }}</p>
        <p class="doctor-row__status"><span class="doctor-row__dot"></span> {{ $doctor['hours'] }}</p>
    </div>
    @if ($open)
        <a href="{{ Route::has('buat-janji') ? route('buat-janji') : '#' }}" class="btn btn--cta">Antre</a>
    @else
        {{-- Di luar jam layanan tombol antre dimatikan agar tidak menjanjikan
             slot yang tidak bisa dilayani hari ini. --}}
        <span class="btn btn--cta" aria-disabled="true" title="Layanan sudah tutup">Tutup</span>
    @endif
</li>
