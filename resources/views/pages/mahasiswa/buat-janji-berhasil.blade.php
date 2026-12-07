@extends('layouts.mahasiswa')

@section('title', 'Tiket Janji · Klinik UPN "Veteran" Jawa Timur')

@section('content')
<div class="container page">

    <x-page-head
        title="Janji temu terdaftar"
        subtitle="Simpan nomor antrean ini. Tunjukkan kepada petugas saat tiba di klinik."
        eyebrow="Langkah 3 dari 3 · Nomor antrean terbit"
    >
        <x-slot:actions>
            <a href="{{ route('beranda') }}" class="btn btn--white btn--md">
                <x-icon name="layout-dashboard" :size="16" /> Beranda
            </a>
            <a href="{{ route('buat-janji') }}" class="btn btn--soft btn--md">
                <x-icon name="calendar-check" :size="16" /> Buat janji lain
            </a>
        </x-slot:actions>
    </x-page-head>

    <div class="content-grid" style="margin-top: var(--sp-20);">
        <div class="content-stack">
            <article class="ticket">
                <div class="ticket__head">
                    <div>
                        <p class="ticket__eyebrow">Tiket janji temu</p>
                        <h2 class="ticket__title">{{ $antrean->layanan->nama }}</h2>
                        <p class="ticket__subtitle">{{ $antrean->dokter->namaLengkap() }} &middot; {{ $antrean->jadwal->ruang ?? 'Ruang periksa' }}</p>
                    </div>
                    <p class="ticket__number" aria-label="Nomor antrean {{ $antrean->nomor }}">{{ $antrean->nomor }}</p>
                </div>

                <div class="ticket__body">
                    <div class="ticket__rows">
                        <div class="ticket__row">
                            <span class="ticket__label">Nama pasien</span>
                            <span class="ticket__value">{{ $antrean->mahasiswa->nama }}</span>
                        </div>
                        <div class="ticket__row">
                            <span class="ticket__label">NIM</span>
                            <span class="ticket__value">{{ $antrean->mahasiswa->nim_nip }}</span>
                        </div>
                        <div class="ticket__row">
                            <span class="ticket__label">Tanggal praktik</span>
                            <span class="ticket__value">{{ $antrean->tanggal->locale('id')->translatedFormat('l, j F Y') }}</span>
                        </div>
                        <div class="ticket__row">
                            <span class="ticket__label">Jam sesi</span>
                            <span class="ticket__value">{{ $antrean->slot_mulai }}–{{ $antrean->slot_selesai }} WIB</span>
                        </div>
                        <div class="ticket__row">
                            <span class="ticket__label">Urutan</span>
                            <span class="ticket__value">Ke-{{ $antrean->urutan }} dari kuota {{ $antrean->jadwal->kuota ?? '—' }}</span>
                        </div>
                        <div class="ticket__row">
                            <span class="ticket__label">Status</span>
                            <span class="ticket__value"><x-status-badge :value="$antrean->status" /></span>
                        </div>
                        <div class="ticket__row">
                            <span class="ticket__label">Keluhan tercatat</span>
                            <span class="ticket__value">{{ $antrean->keluhan }}</span>
                        </div>
                    </div>

                    {{-- Barcode placeholder: kotak-kotak meniru QR sampai generator asli dipasang. --}}
                    <div class="ticket__qr">
                        <div class="ticket__barcode" role="img" aria-label="Barcode placeholder untuk nomor {{ $antrean->nomor }}">
                            @for ($i = 0; $i < 81; $i++)
                                <span></span>
                            @endfor
                        </div>
                        <p class="ticket__code">{{ $antrean->nomor }}</p>
                        <p class="ticket__note">Tunjukkan barcode ini di loket pendaftaran.</p>
                    </div>
                </div>

                <div class="ticket__foot">
                    <p class="ticket__note" style="text-align: left;">
                        Datang 10 menit sebelum jam sesi. Antrean yang dipanggil tetapi tidak dikonfirmasi dalam
                        {{ \App\Support\Constants::BATAS_KONFIRMASI_MENIT }} menit dibatalkan otomatis.
                    </p>
                    <div class="ticket__actions">
                        <button type="button" class="btn btn--white btn--md" onclick="window.print()">
                            <x-icon name="clipboard" :size="16" /> Cetak tiket
                        </button>
                        <a href="{{ route('antrean.live') }}" class="btn btn--soft btn--md">
                            <x-icon name="radio" :size="16" /> Pantau antrean
                        </a>
                    </div>
                </div>
            </article>
        </div>

        <aside class="content-stack">
            <section class="panel">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Persiapan</p>
                        <h2 class="panel__title">Sebelum berangkat</h2>
                    </div>
                </div>
                <div class="panel__body">
                    <ul class="auth__points" style="color: var(--color-text);">
                        <li class="auth__point" style="color: var(--color-text);">
                            <x-icon name="badge-check" :size="16" /> Bawa KTM fisik atau kartu digital SIAKAD.
                        </li>
                        <li class="auth__point" style="color: var(--color-text);">
                            <x-icon name="clock" :size="16" /> Tiba paling lambat 10 menit sebelum sesi.
                        </li>
                        <li class="auth__point" style="color: var(--color-text);">
                            <x-icon name="clipboard" :size="16" /> Catat obat yang sedang dikonsumsi.
                        </li>
                    </ul>
                </div>
                <div class="panel__footer">
                    <a href="{{ route('riwayat-medis') }}" class="btn btn--white btn--md btn--block">
                        <x-icon name="clipboard" :size="16" /> Riwayat medis saya
                    </a>
                </div>
            </section>

            <section class="panel">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Lokasi</p>
                        <h2 class="panel__title">Gedung Wahidin</h2>
                    </div>
                </div>
                <div class="panel__body">
                    <p>Lantai 1, Jl. Raya Rungkut Madya, Gunung Anyar, Surabaya.</p>
                    <p class="field__help" style="padding-top: var(--sp-8);">
                        Darurat kampus: <strong>(031) 870 6369</strong>
                    </p>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
