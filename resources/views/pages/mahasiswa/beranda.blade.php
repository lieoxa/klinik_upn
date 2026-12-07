@extends('layouts.mahasiswa')

@section('title', 'Beranda · Klinik UPN "Veteran" Jawa Timur')

@section('content')
<div class="container page">

    <section class="hero" aria-labelledby="hero-title">
        <div class="hero__grid">
            <div>
                <span class="hero__badge"><x-icon name="shield-check" :size="14" /> Layanan Terintegrasi Kampus</span>
                <h1 class="hero__title" id="hero-title">Buat Janji Pemeriksaan Online</h1>
                <p class="hero__lead">Pilih poli, dokter spesialis, &amp; jam konsultasi tanpa antre fisik di klinik. Registrasi rekam medis langsung terhubung dengan SIAKAD UPN.</p>
                <div class="hero__actions">
                    <a href="{{ Route::has('buat-janji') ? route('buat-janji') : '#' }}" class="btn btn--soft btn--lg">
                        Daftar Sekarang <x-icon name="arrow-right" :size="16" />
                    </a>
                    <span class="hero__note"><x-icon name="badge-check" :size="16" /> Layanan Bebas Biaya Mahasiswa &amp; Dosen UPN</span>
                </div>
            </div>

            <aside class="hero__panel" aria-label="Ringkasan antrean hari ini">
                <div class="hero__panel-top">
                    <span class="hero__panel-icon"><x-icon name="heart-pulse" :size="24" /></span>
                    <span class="hero__status">{{ $queue['status'] }}</span>
                </div>
                <p class="hero__queue-label" style="margin-top: 0;">Antrean hari ini</p>
                <p class="hero__queue-count">
                    <span class="hero__queue-number">{{ $queue['count'] }}</span>
                    <span class="hero__queue-unit">pasien menunggu</span>
                </p>
                <div class="hero__location" style="color: white;">
                    <x-icon name="map-pin-light" :size="16" />
                    <p class="hero__location-text">
                        <strong class="hero__location-title">{{ $queue['place'] }}</strong>
                        {{ $queue['capacity'] }}
                    </p>
                </div>
            </aside>
        </div>
    </section>

    <section class="greeting" aria-labelledby="greeting-title">
        <div>
            <h2 class="greeting__title" id="greeting-title">Halo, {{ $user['name'] }}</h2>
            <p class="greeting__text">Selamat datang di Portal Layanan Kesehatan Kampus UPN "Veteran" Jawa Timur</p>
        </div>
        <div class="date-card">
            <x-icon name="calendar" :size="20" />
            <div>
                <span class="date-card__label">Hari Pelayanan</span>
                <span class="date-card__value">{{ $today }}</span>
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="layanan-title">
        <p class="section__eyebrow">Layanan Kesehatan Utama</p>
        <h2 class="section__title" id="layanan-title">Akses Cepat &amp; Fasilitas Klinik</h2>
        <div class="service-grid">
            @foreach ($services as $item)
                <x-service-card :item="$item" />
            @endforeach
        </div>
    </section>

    <div class="split">
        <section class="duty-card" aria-labelledby="duty-title">
            <header class="duty-card__header">
                <div>
                    <p class="duty-card__eyebrow">Jaga Hari Ini</p>
                    <h2 class="duty-card__title" id="duty-title">Dokter Bertugas</h2>
                </div>
                <span class="duty-card__chip"><x-icon name="clock-sm" :size="14" /> Jam Layanan: {{ \App\Support\Constants::JAM_MULAI }} – {{ \App\Support\Constants::JAM_SELESAI }} WIB</span>
            </header>
            @if (empty($doctors))
                <div class="duty-card__list">
                    <p class="empty-state__text">Tidak ada jadwal praktik hari ini. Lihat <a href="{{ route('jadwal-dokter') }}">jadwal dokter</a> untuk hari lain.</p>
                </div>
            @else
                <ul class="duty-card__list">
                    @foreach ($doctors as $doctor)
                        <x-doctor-row :doctor="$doctor" :open="$queue['status'] === 'Buka Sekarang'" />
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="info-title">
            <div class="info-list__heading">
                <x-icon name="sparkles" :size="16" />
                <h2 class="info-list__title" id="info-title">Informasi &amp; Edukasi Sivitas</h2>
            </div>
            @foreach ($infos as $info)
                <x-info-card :info="$info" />
            @endforeach
        </section>
    </div>

</div>
@endsection
