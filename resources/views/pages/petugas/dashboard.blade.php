@extends('layouts.petugas')

@section('title', 'Dashboard · Ruang Kerja Petugas')

@section('content')
    <header class="page-head">
        <div class="page-head__main">
            <div class="page-head__meta">
                <span class="page-head__code">{{ $shift }}</span>
                <span class="page-head__date">{{ $today }} &middot; Shift pelayanan</span>
            </div>
            <h1 class="page-head__title">Dashboard Klinik</h1>
            <p class="page-head__text">
                Ringkasan aktivitas hari ini: antrean berjalan, pengajuan peminjaman, dan pengembalian yang menunggu verifikasi.
            </p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('petugas.antrean') }}" class="btn btn--white btn--md">
                <x-icon name="list-ordered" :size="16" /> Kelola antrean
            </a>
            <a href="{{ route('petugas.dashboard') }}" class="btn btn--soft btn--md">
                <x-icon name="refresh" :size="16" /> Muat ulang
            </a>
        </div>
    </header>

    @if (session('status'))
        <div class="notice" role="status">
            <p class="notice__text"><x-icon name="check-circle" :size="14" /> {{ session('status') }}</p>
        </div>
    @endif

    <section class="stat-grid" aria-label="Ringkasan hari ini">
        <x-stat-card label="Antrean hari ini" :value="$stat['antrean_hari_ini']" icon="list-ordered" tone="green" />
        <x-stat-card label="Antrean aktif" :value="$stat['antrean_aktif']" icon="bell-ring" tone="blue" />
        <x-stat-card label="Pengajuan pinjam" :value="$stat['peminjaman_pengajuan']" icon="boxes" tone="amber" />
        <x-stat-card label="Pengembalian pending" :value="$stat['pengembalian_pending']" icon="package-check" tone="red" />
    </section>

    <div class="dash-grid">
        <section class="panel" aria-labelledby="antrean-aktif">
            <div class="panel__header">
                <div>
                    <p class="panel__eyebrow">Antrean berjalan</p>
                    <h2 class="panel__title" id="antrean-aktif">Antrean aktif hari ini</h2>
                    <p class="panel__text">{{ $antreanMenunggu }} pasien masih menunggu dipanggil.</p>
                </div>
                <a href="{{ route('petugas.antrean') }}" class="btn btn--white btn--xs">Lihat semua</a>
            </div>

            <div class="panel__body">
                @if ($antreanHariIni->isEmpty())
                    <x-empty-state
                        title="Belum ada antrean aktif"
                        message="Antrean akan muncul setelah mahasiswa membuat janji untuk hari ini."
                        icon="list-ordered"
                    />
                @else
                    <ul class="dash-list">
                        @foreach ($antreanHariIni as $a)
                            <li class="dash-item">
                                <span class="dash-item__icon"><x-icon name="list-ordered" :size="16" /></span>
                                <div class="dash-item__body">
                                    <p class="dash-item__label">{{ $a->nomor }} &middot; {{ $a->mahasiswa->nama }}</p>
                                    <p class="dash-item__meta">
                                        {{ $a->layanan->nama }} &middot; {{ $a->dokter->namaLengkap() }} &middot;
                                        {{ $a->slot_mulai }}–{{ $a->slot_selesai }}
                                    </p>
                                </div>
                                <x-status-badge :value="$a->status" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="panel__footer">
                <p class="panel__text" style="padding: 0;">
                    <x-icon name="clock" :size="12" />
                    Konfirmasi kehadiran maksimal {{ \App\Support\Constants::BATAS_KONFIRMASI_MENIT }} menit setelah dipanggil.
                </p>
                <div class="panel__footer-actions">
                    <a href="{{ route('petugas.antrean') }}" class="btn btn--primary btn--xs">
                        <x-icon name="bell-ring" :size="14" /> Panggil pasien
                    </a>
                </div>
            </div>
        </section>

        <div class="content-stack">
            <section class="panel" aria-labelledby="peminjaman-baru">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Peminjaman</p>
                        <h2 class="panel__title" id="peminjaman-baru">Menunggu tindakan</h2>
                    </div>
                </div>
                <div class="panel__body">
                    @if ($peminjamanTerbaru->isEmpty())
                        <p class="panel__text">Tidak ada pengajuan peminjaman yang menunggu.</p>
                    @else
                        <ul class="dash-list">
                            @foreach ($peminjamanTerbaru as $p)
                                <li class="dash-item">
                                    <span class="dash-item__icon"><x-icon name="box" :size="16" /></span>
                                    <div class="dash-item__body">
                                        <p class="dash-item__label">{{ $p->alat?->nama ?? 'Alat' }} &middot; {{ $p->jumlah }} unit</p>
                                        <p class="dash-item__meta">{{ $p->peminjam?->nama }} &middot; #{{ $p->nomor }}</p>
                                    </div>
                                    <x-status-badge :value="$p->status" />
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <div class="panel__footer">
                    <a href="{{ route('petugas.peminjaman') }}" class="btn btn--white btn--xs btn--block">
                        Verifikasi peminjaman
                    </a>
                </div>
            </section>

            <section class="panel" aria-labelledby="inventaris">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Inventaris</p>
                        <h2 class="panel__title" id="inventaris">Kondisi master data</h2>
                    </div>
                </div>
                <div class="panel__body">
                    <div class="ticket__rows">
                        <div class="ticket__row">
                            <span class="ticket__label">Dokter aktif</span>
                            <span class="ticket__value">{{ $stat['dokter_aktif'] }}</span>
                        </div>
                        <div class="ticket__row">
                            <span class="ticket__label">Alat aktif</span>
                            <span class="ticket__value">{{ $stat['alat_aktif'] }}</span>
                        </div>
                        <div class="ticket__row">
                            <span class="ticket__label">Stok menipis (≤1)</span>
                            <span class="ticket__value" style="color: {{ $stat['stok_rendah'] > 0 ? 'var(--color-danger)' : 'inherit' }};">
                                {{ $stat['stok_rendah'] }}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="panel__footer">
                    <div class="panel__footer-actions">
                        <a href="{{ route('petugas.alat') }}" class="btn btn--white btn--xs">Data alat</a>
                        <a href="{{ route('petugas.dokter') }}" class="btn btn--white btn--xs">Data dokter</a>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
