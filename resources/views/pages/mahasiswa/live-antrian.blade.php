@extends('layouts.mahasiswa')

@section('title', 'Live Antrian · Klinik UPN "Veteran" Jawa Timur')

@section('content')
<div class="container page">

    <x-page-head
        title="Live antrian"
        subtitle="Pantau nomor yang sedang dipanggil dan posisi antrean Anda hari ini."
        :eyebrow="$today . ' · Data langsung dari meja petugas'"
    >
        <x-slot:actions>
            <a href="{{ route('antrean.live') }}" class="btn btn--white btn--md">
                <x-icon name="refresh" :size="16" /> Muat ulang
            </a>
        </x-slot:actions>
    </x-page-head>

    <section class="board" aria-labelledby="board-title" style="margin-top: var(--sp-20);">
        <div class="board__top">
            <div>
                <p class="board__label" id="board-title">Sedang dipanggil</p>
                <p class="board__number">{{ $dipanggil->nomor ?? '—' }}</p>
                <p class="board__sub">
                    @if ($dipanggil)
                        {{ $dipanggil->mahasiswa->nama }} &middot; {{ $dipanggil->layanan->nama }} &middot; {{ $dipanggil->dokter->namaLengkap() }}
                    @else
                        Belum ada antrean yang dipanggil saat ini.
                    @endif
                </p>
            </div>
            <span class="board__live"><span class="board__live-dot"></span> Live</span>
        </div>

        <div class="board__meta">
            <span class="board__pill"><x-icon name="users" :size="14" /> {{ $totalMenunggu }} pasien menunggu</span>
            <span class="board__pill"><x-icon name="clock" :size="14" /> Rata-rata 10 menit per pasien</span>
            <span class="board__pill"><x-icon name="map-pin" :size="14" /> Gedung Wahidin lantai 1</span>
            <span class="board__pill"><x-icon name="refresh" :size="14" /> Diperbarui <span data-refresh-label>baru saja</span></span>
        </div>
    </section>

    <div class="content-grid" style="margin-top: var(--sp-20);">

        <section class="panel" aria-labelledby="daftar-title">
            <div class="panel__header">
                <div>
                    <p class="panel__eyebrow">Papan tunggu</p>
                    <h2 class="panel__title" id="daftar-title">Antrean hari ini</h2>
                    <p class="panel__text">{{ count($daftar) }} antrean ditampilkan.</p>
                </div>
            </div>

            <div class="panel__body">
                <div class="chip-row" style="padding-top: 0; padding-bottom: var(--sp-16);">
                    @foreach ($poli as $item)
                        <a href="{{ route('antrean.live', array_filter(['poli' => $item['slug']])) }}"
                           @class(['chip', 'chip--solid' => $item['active']])
                           @if ($item['active']) aria-current="true" @endif>{{ $item['label'] }}</a>
                    @endforeach
                </div>

                @if ($daftar->isEmpty())
                    <x-empty-state
                        title="Belum ada antrean"
                        message="Belum ada antrean pada filter ini. Antrean muncul setelah mahasiswa membuat janji."
                        icon="list-ordered"
                    />
                @else
                    <ul class="queue-list">
                        @foreach ($daftar as $a)
                            <li @class(['queue-row', 'queue-row--current' => $a->status === \App\Enums\StatusAntrean::DIPANGGIL])>
                                <span class="queue-row__number">{{ $a->nomor }}</span>
                                <div class="queue-row__body">
                                    <p class="queue-row__name">
                                        {{ $a->mahasiswa->nama }}
                                        @if ($antreanSaya && $a->id === $antreanSaya->id)
                                            <span class="tag tag--live" style="margin-left: var(--sp-6);">Anda</span>
                                        @endif
                                    </p>
                                    <p class="queue-row__meta">{{ $a->layanan->nama }} &middot; {{ $a->dokter->namaLengkap() }}</p>
                                </div>
                                <span class="queue-row__slot">{{ $a->slot_mulai }}–{{ $a->slot_selesai }}</span>
                                <x-status-badge :value="$a->status" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        <aside class="content-stack">
            <section class="panel is-sticky">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Posisi Anda</p>
                        <h2 class="panel__title">Antrean saya</h2>
                    </div>
                </div>

                <div class="panel__body">
                    @if ($antreanSaya)
                        <div class="ticket__rows">
                            <div class="ticket__row">
                                <span class="ticket__label">Nomor</span>
                                <span class="ticket__value">{{ $antreanSaya->nomor }}</span>
                            </div>
                            <div class="ticket__row">
                                <span class="ticket__label">Poli</span>
                                <span class="ticket__value">{{ $antreanSaya->layanan->nama }}</span>
                            </div>
                            <div class="ticket__row">
                                <span class="ticket__label">Sesi</span>
                                <span class="ticket__value">{{ $antreanSaya->slot_mulai }}–{{ $antreanSaya->slot_selesai }}</span>
                            </div>
                            <div class="ticket__row">
                                <span class="ticket__label">Status</span>
                                <span class="ticket__value"><x-status-badge :value="$antreanSaya->status" /></span>
                            </div>
                            <div class="ticket__row">
                                <span class="ticket__label">Antrean di depan</span>
                                <span class="ticket__value">{{ $diDepan }} pasien</span>
                            </div>
                        </div>

                        @if ($estimasiMenit !== null && $antreanSaya->status === \App\Enums\StatusAntrean::MENUNGGU)
                            <div class="notice" style="margin-top: var(--sp-16);">
                                <p class="notice__text">
                                    <x-icon name="clock" :size="14" />
                                    Estimasi tunggu &plusmn;{{ $estimasiMenit }} menit.
                                </p>
                            </div>
                        @endif
                    @else
                        <x-empty-state
                            title="Belum ada janji hari ini"
                            message="Anda belum memiliki antrean aktif untuk hari ini."
                            icon="calendar-check"
                        >
                            <x-slot:action>
                                <a href="{{ route('buat-janji') }}" class="btn btn--soft btn--xs">Buat janji</a>
                            </x-slot:action>
                        </x-empty-state>
                    @endif
                </div>
            </section>

            <section class="panel">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Catatan</p>
                        <h2 class="panel__title">Saat nomor dipanggil</h2>
                    </div>
                </div>
                <div class="panel__body">
                    <p>
                        Datang ke ruang periksa dalam
                        {{ \App\Support\Constants::BATAS_KONFIRMASI_MENIT }} menit.
                        Lewat dari itu antrean dibatalkan otomatis dan Anda perlu membuat janji baru.
                    </p>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
