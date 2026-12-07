@extends('layouts.mahasiswa')

@section('title', 'Jadwal Dokter · Klinik UPN "Veteran" Jawa Timur')

@section('content')
<div class="container page">

    <x-page-head
        title="Jadwal Dokter"
        subtitle="Jadwal praktik mingguan seluruh poli. Pilih hari untuk melihat dokter yang bertugas, lalu buat janji pada sesi yang sesuai."
        eyebrow="Jam layanan {{ $jamLayanan }} · {{ $totalJadwal }} sesi praktik aktif"
    >
        <x-slot:actions>
            <a href="{{ route('antrean.live') }}" class="btn btn--white btn--md">
                <x-icon name="radio" :size="16" /> Live antrean
            </a>
            <a href="{{ route('buat-janji') }}" class="btn btn--primary btn--md">
                <x-icon name="calendar-check" :size="16" /> Buat janji
            </a>
        </x-slot:actions>
    </x-page-head>

    <nav class="day-nav" aria-label="Filter hari praktik">
        <a href="{{ route('jadwal-dokter', array_filter(['layanan' => $layananId])) }}"
           @class(['day-nav__item', 'day-nav__item--active' => ! request('hari')])>
            Semua hari
        </a>
        @foreach ($hari as $h)
            <a href="{{ route('jadwal-dokter', array_filter(['hari' => $h->value, 'layanan' => $layananId])) }}"
               @class(['day-nav__item', 'day-nav__item--active' => request('hari') === $h->value])>
                <span class="day-nav__dot" aria-hidden="true"></span> {{ $h->label() }}
            </a>
        @endforeach
    </nav>

    @if ($layanan->isNotEmpty())
        <div class="chip-row" aria-label="Filter poli">
            <a href="{{ route('jadwal-dokter', array_filter(['hari' => request('hari')])) }}"
               @class(['chip', 'chip--solid' => ! $layananId])>Semua poli</a>
            @foreach ($layanan as $l)
                <a href="{{ route('jadwal-dokter', array_filter(['layanan' => $l->id, 'hari' => request('hari')])) }}"
                   @class(['chip', 'chip--solid' => $layananId === $l->id])>{{ $l->nama }}</a>
            @endforeach
        </div>
    @endif

    <div class="content-grid content-grid--wide-aside">
        <div class="content-stack">
            @php
                $filterHari = request('hari');
                $filterIso = $filterHari ? \App\Enums\Hari::tryFrom($filterHari)?->iso() : null;
                $grupTampil = $jadwal->filter(fn ($items, $iso) => ! $filterIso || $iso === $filterIso);
            @endphp

            @if ($grupTampil->isEmpty())
                <x-empty-state
                    title="Belum ada jadwal"
                    message="Tidak ada sesi praktik yang cocok dengan filter ini. Coba pilih hari atau poli lain."
                    icon="calendar-days"
                />
            @else
                @foreach ($grupTampil as $iso => $items)
                    @php
                        $hariItem = $items->first()->hari;
                    @endphp
                    <section class="day-group" aria-labelledby="hari-{{ $iso }}">
                        <div class="day-group__head">
                            <h2 class="day-group__title" id="hari-{{ $iso }}">{{ $hariItem->label() }}</h2>
                            <span class="day-group__count">{{ $items->count() }} sesi</span>
                            @if ($hariItem === $hariIni)
                                <span class="day-group__today">Hari ini</span>
                            @endif
                        </div>

                        <div class="schedule-grid">
                            @foreach ($items as $j)
                                @php
                                    $inisial = \Illuminate\Support\Str::upper(
                                        collect(explode(' ', \Illuminate\Support\Str::of($j->dokter->nama)->replace(['dr.', 'Ns.', 'Apt.', ','], '')->squish()->value()))
                                            ->filter()->take(2)->map(fn ($k) => \Illuminate\Support\Str::substr($k, 0, 1))->implode('')
                                    ) ?: 'DR';
                                @endphp
                                <article @class(['schedule-card', 'schedule-card--off' => ! $j->aktif])>
                                    <div class="schedule-card__top">
                                        <div class="schedule-card__person">
                                            <span class="schedule-card__avatar">{{ $inisial }}</span>
                                            <div>
                                                <p class="schedule-card__name">{{ $j->dokter->namaLengkap() }}</p>
                                                <p class="schedule-card__meta">{{ $j->layanan->nama }} &middot; {{ $j->dokter->spesialisasi }}</p>
                                            </div>
                                        </div>
                                        <div class="schedule-card__time">
                                            <span class="schedule-card__hours">{{ $j->jam_mulai }}–{{ $j->jam_selesai }}</span>
                                            <span class="schedule-card__room">{{ $j->ruang }}</span>
                                        </div>
                                    </div>

                                    <div class="schedule-card__foot">
                                        <span class="schedule-card__quota">
                                            <x-icon name="users" :size="14" /> Kuota {{ $j->kuota }} pasien
                                        </span>
                                        @if ($j->aktif)
                                            <a href="{{ route('buat-janji', ['jadwal' => $j->id]) }}" class="btn btn--soft btn--xs">
                                                Buat janji <x-icon name="arrow-right" :size="14" />
                                            </a>
                                        @else
                                            <span class="tag">Tidak aktif</span>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            @endif
        </div>

        <aside class="content-stack">
            <section class="panel is-sticky">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Dokter aktif</p>
                        <h2 class="panel__title">{{ $dokter->count() }} dokter praktik</h2>
                        <p class="panel__text">Data dari master dokter klinik. Spesialisasi mengikuti poli tempat dokter bertugas.</p>
                    </div>
                </div>
                <div class="panel__body">
                    @if ($dokter->isEmpty())
                        <p class="panel__text">Belum ada dokter aktif.</p>
                    @else
                        <div class="doctor-grid" style="grid-template-columns: minmax(0, 1fr);">
                            @foreach ($dokter->take(4) as $d)
                                @php
                                    $inisial = \Illuminate\Support\Str::upper(
                                        collect(explode(' ', \Illuminate\Support\Str::of($d->nama)->replace(['dr.', 'Ns.', 'Apt.', ','], '')->squish()->value()))
                                            ->filter()->take(2)->map(fn ($k) => \Illuminate\Support\Str::substr($k, 0, 1))->implode('')
                                    ) ?: 'DR';
                                @endphp
                                <article class="doctor-card">
                                    <div class="doctor-card__top">
                                        <span class="doctor-card__avatar">{{ $inisial }}</span>
                                        <div>
                                            <p class="doctor-card__name">{{ $d->namaLengkap() }}</p>
                                            <p class="doctor-card__spec">{{ $d->layanan?->nama ?? $d->spesialisasi }}</p>
                                        </div>
                                    </div>
                                    <div class="doctor-card__stats">
                                        <span class="tag"><x-icon name="sparkle" :size="12" /> {{ number_format($d->rating, 1) }} rating</span>
                                        <span class="tag">{{ $d->pengalaman_tahun }} tahun</span>
                                    </div>
                                    <div class="doctor-card__days">
                                        @forelse ($d->jadwal as $jd)
                                            <span class="doctor-card__day">{{ $jd->hari->label() }} {{ $jd->jam_mulai }}</span>
                                        @empty
                                            <span class="doctor-card__day">Belum ada jadwal</span>
                                        @endforelse
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="panel__footer">
                    <a href="{{ route('buat-janji') }}" class="btn btn--primary btn--md btn--block">
                        <x-icon name="calendar-check" :size="16" /> Buat janji pemeriksaan
                    </a>
                </div>
            </section>

            <section class="panel">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Catatan</p>
                        <h2 class="panel__title">Sebelum memilih sesi</h2>
                    </div>
                </div>
                <div class="panel__body">
                    <ul class="auth__points">
                        <li class="auth__point" style="color: var(--color-text);">
                            <x-icon name="clock" :size="16" /> Datang 10 menit sebelum jam sesi dimulai.
                        </li>
                        <li class="auth__point" style="color: var(--color-text);">
                            <x-icon name="users" :size="16" /> Kuota menunjukkan jumlah pasien per sesi.
                        </li>
                        <li class="auth__point" style="color: var(--color-text);">
                            <x-icon name="calendar-range" :size="16" /> Jadwal dapat berubah bila dokter berhalangan.
                        </li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
