@extends('layouts.mahasiswa')

@section('title', 'Riwayat Medis · Klinik UPN "Veteran" Jawa Timur')

@section('content')
<div class="container page">

    <x-page-head
        title="Riwayat Medis"
        subtitle="Arsip pemeriksaan Anda di klinik kampus, termasuk diagnosis, catatan dokter, dan e-resep yang bisa diambil di loket farmasi."
        :eyebrow="$terakhir
            ? 'Pemeriksaan terakhir ' . $terakhir->created_at->locale('id')->translatedFormat('j F Y')
            : 'Belum ada pemeriksaan tercatat'"
    >
        <x-slot:actions>
            <a href="{{ route('peminjaman.formulir') }}" class="btn btn--white btn--md">
                <x-icon name="box" :size="16" /> Pinjam alat
            </a>
            <a href="{{ route('buat-janji') }}" class="btn btn--primary btn--md">
                <x-icon name="calendar-check" :size="16" /> Buat janji
            </a>
        </x-slot:actions>
    </x-page-head>

    <div class="summary-row">
        <div class="summary-tile">
            <p class="summary-tile__label">Total kunjungan</p>
            <p class="summary-tile__value">{{ $rekam->count() }}</p>
        </div>
        <div class="summary-tile">
            <p class="summary-tile__label">Item resep</p>
            <p class="summary-tile__value">{{ $totalResep }}</p>
        </div>
        <div class="summary-tile">
            <p class="summary-tile__label">Kunjungan terakhir</p>
            <p class="summary-tile__value" style="font-size: var(--fs-16);">
                {{ $terakhir ? $terakhir->created_at->locale('id')->translatedFormat('j M Y') : '—' }}
            </p>
        </div>
    </div>

    <div class="content-grid">
        <section aria-labelledby="daftar-rekam">
            <div class="panel__header" style="padding-inline: 0; border-bottom: 0;">
                <div>
                    <p class="panel__eyebrow">Arsip pribadi</p>
                    <h2 class="panel__title" id="daftar-rekam">Daftar pemeriksaan</h2>
                </div>
            </div>

            @if ($rekam->isEmpty())
                <x-empty-state
                    title="Belum ada rekam medis"
                    message="Rekam medis muncul setelah Anda menyelesaikan pemeriksaan di klinik. Buat janji terlebih dahulu bila belum pernah datang."
                    icon="clipboard"
                >
                    <x-slot:action>
                        <a href="{{ route('buat-janji') }}" class="btn btn--soft btn--md">Buat janji pemeriksaan</a>
                    </x-slot:action>
                </x-empty-state>
            @else
                <ul class="visit-list">
                    @foreach ($rekam as $r)
                        <li>
                            <a href="{{ route('riwayat-medis.show', $r) }}" class="visit">
                                <span class="visit__date" aria-hidden="true">
                                    <span class="visit__day">{{ $r->created_at->format('d') }}</span>
                                    <span class="visit__month">{{ $r->created_at->locale('id')->translatedFormat('M') }}</span>
                                    <span class="visit__year">{{ $r->created_at->format('Y') }}</span>
                                </span>

                                <div class="visit__body">
                                    <p class="visit__title">{{ $r->diagnosis ?: 'Pemeriksaan umum' }}</p>
                                    <p class="visit__meta">
                                        {{ $r->dokter->namaLengkap() }}
                                        @if ($r->antrean?->layanan)
                                            &middot; {{ $r->antrean->layanan->nama }}
                                        @endif
                                        &middot; {{ $r->created_at->locale('id')->translatedFormat('H:i') }} WIB
                                    </p>
                                    <div class="visit__tags">
                                        @if ($r->kode_icd)
                                            <span class="tag">ICD {{ $r->kode_icd }}</span>
                                        @endif
                                        @if ($r->resepItem->isNotEmpty())
                                            <span class="tag">{{ $r->resepItem->count() }} item resep</span>
                                        @endif
                                        @if ($r->obat_diambil_pada)
                                            <span class="tag tag--live">Obat sudah diambil</span>
                                        @elseif ($r->resepItem->isNotEmpty())
                                            <span class="tag tag--warning">Obat belum diambil</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="visit__aside">
                                    <span class="visit__code">{{ $r->kode }}</span>
                                    <span class="visit__cta">Lihat detail <x-icon name="arrow-right" :size="12" /></span>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <aside class="content-stack">
            <section class="panel is-sticky">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Informasi pribadi</p>
                        <h2 class="panel__title">Data kesehatan Anda</h2>
                    </div>
                </div>
                <div class="panel__body">
                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="detail-item__label">Nama</span>
                            <span class="detail-item__value">{{ auth()->user()->nama }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">NIM</span>
                            <span class="detail-item__value">{{ auth()->user()->nim_nip }}</span>
                        </div>
                        <div class="detail-item" style="grid-column: 1 / -1;">
                            <span class="detail-item__label">Alergi tercatat</span>
                            <span class="detail-item__value detail-item__value--prose">{{ auth()->user()->alergi ?: 'Tidak ada alergi yang dilaporkan.' }}</span>
                        </div>
                    </div>

                    <div class="notice" style="margin-top: var(--sp-16);">
                        <p class="notice__text">
                            <x-icon name="shield-check" :size="14" />
                            Rekam medis bersifat rahasia dan hanya dapat dilihat oleh Anda serta tenaga medis klinik.
                        </p>
                    </div>
                </div>
                <div class="panel__footer">
                    <a href="{{ route('antrean.live') }}" class="btn btn--white btn--md btn--block">
                        <x-icon name="radio" :size="16" /> Pantau antrean hari ini
                    </a>
                </div>
            </section>

            <section class="panel">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Ambil obat</p>
                        <h2 class="panel__title">Loket farmasi</h2>
                    </div>
                </div>
                <div class="panel__body">
                    <p>E-resep dapat diambil di loket farmasi klinik pada jam layanan dengan menunjukkan KTM.</p>
                    <p class="field__help" style="padding-top: var(--sp-8);">
                        Senin–Jumat, {{ \App\Support\Constants::JAM_MULAI }}–{{ \App\Support\Constants::JAM_SELESAI }} WIB.
                    </p>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
