@extends('layouts.mahasiswa')

@section('title', 'Notifikasi · Klinik UPN "Veteran" Jawa Timur')

@section('content')
<div class="container page">

    <x-page-head
        title="Notifikasi"
        subtitle="Pemberitahuan antrean, peminjaman alat, dan pengembalian yang perlu Anda tindak lanjuti."
        :eyebrow="$belumDibaca > 0
            ? $belumDibaca . ' notifikasi belum dibaca'
            : 'Semua notifikasi sudah dibaca'"
    >
        <x-slot:actions>
            @if ($belumDibaca > 0)
                <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                    @csrf
                    <button type="submit" class="btn btn--white btn--md">
                        <x-icon name="check-circle" :size="16" /> Tandai semua terbaca
                    </button>
                </form>
            @endif
            <a href="{{ route('antrean.live') }}" class="btn btn--primary btn--md">
                <x-icon name="radio" :size="16" /> Live antrean
            </a>
        </x-slot:actions>
    </x-page-head>

    @if (session('status'))
        <div class="notice" role="status">
            <p class="notice__text"><x-icon name="check-circle" :size="14" /> {{ session('status') }}</p>
        </div>
    @endif

    <div class="content-grid">
        <section aria-labelledby="daftar-notif">
            <div class="panel__header" style="padding-inline: 0; border-bottom: 0;">
                <div>
                    <p class="panel__eyebrow">Kotak masuk</p>
                    <h2 class="panel__title" id="daftar-notif">Semua pemberitahuan</h2>
                </div>
            </div>

            @if ($notifikasi->isEmpty())
                <x-empty-state
                    title="Belum ada notifikasi"
                    message="Pemberitahuan akan muncul di sini saat antrean Anda mendekati giliran atau pengajuan peminjaman diverifikasi petugas."
                    icon="bell"
                />
            @else
                <ul class="notif-list">
                    @foreach ($notifikasi as $n)
                        @php
                            $namaIkon = $ikon[$n->tipe->value] ?? 'bell';
                        @endphp
                        <li>
                            <form method="POST" action="{{ route('notifikasi.baca', $n) }}">
                                @csrf
                                <button type="submit" @class(['notif', 'notif--unread' => ! $n->dibaca]) style="width: 100%; text-align: left;">
                                    <span class="notif__icon"><x-icon :name="$namaIkon" :size="18" /></span>
                                    <span class="notif__body">
                                        <span class="notif__title">
                                            {{ $n->judul }}
                                            @unless ($n->dibaca)
                                                <span class="tag tag--live"><span class="tag__dot"></span> Baru</span>
                                            @endunless
                                        </span>
                                        <span class="notif__text" style="display: block;">{{ $n->isi }}</span>
                                        <span class="notif__time" style="display: block;">
                                            {{ $n->created_at->locale('id')->translatedFormat('l, j F Y · H:i') }} WIB
                                        </span>
                                    </span>
                                    <span class="notif__actions">
                                        <span class="btn btn--white btn--xs">
                                            {{ $n->dibaca ? 'Buka' : 'Tandai dibaca' }}
                                        </span>
                                    </span>
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <aside class="content-stack">
            <section class="panel is-sticky">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Ringkasan</p>
                        <h2 class="panel__title">Status kotak masuk</h2>
                    </div>
                </div>
                <div class="panel__body">
                    <div class="ticket__rows">
                        <div class="ticket__row">
                            <span class="ticket__label">Total notifikasi</span>
                            <span class="ticket__value">{{ $notifikasi->count() }}</span>
                        </div>
                        <div class="ticket__row">
                            <span class="ticket__label">Belum dibaca</span>
                            <span class="ticket__value">{{ $belumDibaca }}</span>
                        </div>
                        <div class="ticket__row">
                            <span class="ticket__label">Sudah dibaca</span>
                            <span class="ticket__value">{{ $notifikasi->count() - $belumDibaca }}</span>
                        </div>
                    </div>
                </div>
                <div class="panel__footer">
                    <a href="{{ route('beranda') }}" class="btn btn--white btn--md btn--block">
                        <x-icon name="layout-dashboard" :size="16" /> Kembali ke beranda
                    </a>
                </div>
            </section>

            <section class="panel">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Tips</p>
                        <h2 class="panel__title">Agar tidak terlewat</h2>
                    </div>
                </div>
                <div class="panel__body">
                    <ul class="auth__points">
                        <li class="auth__point" style="color: var(--color-text);">
                            <x-icon name="bell-ring" :size="16" /> Buka Live Antrian saat jam sesi Anda mendekat.
                        </li>
                        <li class="auth__point" style="color: var(--color-text);">
                            <x-icon name="clock" :size="16" /> Konfirmasi kehadiran maksimal {{ \App\Support\Constants::BATAS_KONFIRMASI_MENIT }} menit setelah dipanggil.
                        </li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
