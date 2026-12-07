@extends('layouts.petugas')

@section('title', 'Antrean & Panggilan · Ruang Kerja Petugas')

@section('content')
    <header class="page-head">
        <div class="page-head__main">
            <div class="page-head__meta">
                <span class="page-head__code">{{ $shift }}</span>
                <span class="page-head__date">{{ $today }} · Shift pelayanan</span>
            </div>
            <h1 class="page-head__title">Antrean &amp; Panggilan</h1>
            <p class="page-head__text">Panggil pasien sesuai urutan nomor, lewati yang tidak hadir, dan catat hasil pemeriksaan. Setiap aksi tersimpan langsung ke database.</p>
        </div>
        <div class="page-head__actions">
            <a href="#" class="btn btn--white btn--md"><x-icon name="bell-ring" :size="16" /> Layar Antrean</a>
            <a href="{{ route('petugas.antrean') }}" class="btn btn--soft btn--md"><x-icon name="refresh" :size="16" /> Muat ulang</a>
        </div>
    </header>

    @if (session('status'))
        <div class="notice" role="status">
            <p class="notice__text"><x-icon name="check-circle-blue" :size="14" /> {{ session('status') }}</p>
        </div>
    @endif

    @if ($errors->any())
        <div class="notice" role="alert" style="color: var(--color-danger);">
            <p class="notice__text">{{ $errors->first() }}</p>
        </div>
    @endif

    <section class="stat-grid" aria-label="Ringkasan antrean">
        @foreach ($stats as $stat)
            <x-stat-card :label="$stat['label']" :value="$stat['value']" :icon="$stat['icon']" :tone="$stat['tone']" />
        @endforeach
    </section>

    <section class="filter-card" aria-label="Filter antrean">
        <form class="search" role="search" action="{{ route('petugas.antrean') }}" method="GET">
            <x-icon name="search" :size="16" />
            <input class="search__input" type="search" name="q" value="{{ request('q') }}"
                   placeholder="Cari nomor antrean, nama pasien, NIM, atau dokter…" aria-label="Cari antrean">
            <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        </form>
        <div class="chip-row">
            @foreach ($poli as $item)
                <a href="{{ route('petugas.antrean', array_filter(['poli' => $item['slug'], 'tanggal' => $tanggal])) }}"
                   @class(['chip', 'chip--solid' => $item['active']])
                   @if ($item['active']) aria-current="true" @endif>{{ $item['label'] }}</a>
            @endforeach
        </div>
    </section>

    <div class="status-bar">
        @foreach ($statuses as $status)
            <a href="{{ route('petugas.antrean', array_filter(['status' => $status['slug'], 'tanggal' => $tanggal])) }}"
               @class(['chip', 'chip--lg', 'chip--soft' => $status['active']])
               @if ($status['active']) aria-current="true" @endif>{{ $status['label'] }}</a>
        @endforeach
        <span class="status-bar__count">{{ count($antrean) }} antrean ditampilkan</span>
    </div>

    @if ($sedangDipanggil)
        <aside class="hero__panel" style="margin-top: var(--sp-20); background: var(--color-primary-dark);" aria-label="Sedang dipanggil">
            <p class="hero__queue-label">Sedang dipanggil</p>
            <p class="hero__queue-count">
                <span class="hero__queue-number">{{ $sedangDipanggil->nomor }}</span>
                <span class="hero__queue-unit">{{ $sedangDipanggil->mahasiswa->nama }} · {{ $sedangDipanggil->layanan->nama }}</span>
            </p>
        </aside>
    @endif

    @if (empty($antrean) || $antrean->isEmpty())
        <section class="empty-state" aria-label="Antrean kosong">
            <span class="empty-state__icon"><x-icon name="list-ordered-ink" :size="20" /></span>
            <div>
                <h2 class="empty-state__title">Tidak ada antrean</h2>
                <p class="empty-state__text">Belum ada antrean yang sesuai filter hari ini. Antrean baru akan muncul setelah mahasiswa membuat janji.</p>
            </div>
            <a href="{{ route('petugas.antrean') }}" class="btn btn--white btn--xs">Reset filter</a>
        </section>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Pasien</th>
                        <th>Layanan / Dokter</th>
                        <th>Slot</th>
                        <th>Status</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($antrean as $a)
                        <tr>
                            <td class="table__nomor">{{ $a->nomor }}</td>
                            <td>
                                <div>{{ $a->mahasiswa->nama }}</div>
                                <div class="table__meta">{{ $a->mahasiswa->nim_nip }}</div>
                            </td>
                            <td>
                                <div>{{ $a->layanan->nama }}</div>
                                <div class="table__meta">{{ $a->dokter->namaLengkap() }}</div>
                            </td>
                            <td class="table__meta">{{ $a->slot_mulai ?: '—' }}–{{ $a->slot_selesai ?: '—' }}</td>
                            <td><span class="state state--{{ strtolower($a->status->value) }}">{{ $a->status->label() }}</span></td>
                            <td>
                                <div class="table__actions">
                                    @if ($a->status === \App\Enums\StatusAntrean::MENUNGGU)
                                        <form method="POST" action="{{ route('petugas.antrean.panggil', $a) }}">@csrf<button class="btn btn--soft btn--xs">Panggil</button></form>
                                    @elseif ($a->status === \App\Enums\StatusAntrean::DIPANGGIL)
                                        <form method="POST" action="{{ route('petugas.antrean.konfirmasi', $a) }}">@csrf<button class="btn btn--white btn--xs">Konfirmasi</button></form>
                                        <form method="POST" action="{{ route('petugas.antrean.lewati', $a) }}">@csrf<button class="btn btn--white btn--xs">Lewati</button></form>
                                    @endif
                                    @unless (in_array($a->status, [\App\Enums\StatusAntrean::SELESAI, \App\Enums\StatusAntrean::DIBATALKAN, \App\Enums\StatusAntrean::DILEWATI], true))
                                        <button type="button" class="btn btn--white btn--xs" data-dialog-open="rm-{{ $a->id }}">Rekam Medis</button>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @foreach ($antrean as $a)
            <dialog id="rm-{{ $a->id }}" class="dialog dialog--form dialog--wide">
                <form method="POST" action="{{ route('petugas.antrean.rekam-medis', $a) }}">
                    @csrf
                    <div class="dialog__header">
                        <div>
                            <h2 class="dialog__title">Rekam Medis · {{ $a->nomor }}</h2>
                            <p class="dialog__subtitle">{{ $a->mahasiswa->nama }} · {{ $a->layanan->nama }} · {{ $a->dokter->namaLengkap() }}</p>
                        </div>
                        <button type="button" class="dialog__close" data-dialog-close aria-label="Tutup dialog">&times;</button>
                    </div>

                    <div class="dialog__content">
                        <div class="form-grid form-grid--3">
                            <x-field name="tekanan_darah" label="Tekanan darah" placeholder="120/80" />
                            <x-field name="suhu" label="Suhu (°C)" type="number" step="0.1" placeholder="36.5" />
                            <x-field name="nadi" label="Nadi (bpm)" type="number" placeholder="80" />
                            <x-field name="berat_badan" label="Berat (kg)" type="number" step="0.1" placeholder="60" />
                            <x-field name="tinggi_badan" label="Tinggi (cm)" type="number" step="0.1" placeholder="170" />
                            <x-field name="kode_icd" label="Kode ICD" placeholder="cth. J20.9" />
                        </div>

                        <x-textarea-field name="keluhan" label="Keluhan" :value="$a->keluhan" rows="2" />
                        <x-textarea-field name="anamnesis" label="Anamnesis" rows="2" />
                        <x-textarea-field name="pemeriksaan_fisik" label="Pemeriksaan fisik" rows="2" />
                        <x-textarea-field name="diagnosis" label="Diagnosis" rows="2" required help="Wajib diisi sebelum rekam medis disimpan." />
                        <x-textarea-field name="tindakan" label="Tindakan" rows="2" />
                        <x-textarea-field name="catatan" label="Catatan tambahan" rows="2" />

                        <fieldset class="resep-fieldset">
                            <legend class="field__label">Resep obat</legend>
                            <p class="field__help" style="padding-bottom: var(--sp-8);">Kosongkan bila tidak ada obat yang diresepkan.</p>
                            @for ($i = 0; $i < 3; $i++)
                                <div class="resep-fieldset__row">
                                    <input name="resep[{{ $i }}][nama_obat]" class="field__input" placeholder="Nama obat" aria-label="Nama obat baris {{ $i + 1 }}">
                                    <input name="resep[{{ $i }}][dosis]" class="field__input" placeholder="Dosis" aria-label="Dosis baris {{ $i + 1 }}">
                                    <input name="resep[{{ $i }}][jumlah]" class="field__input" placeholder="Jumlah" aria-label="Jumlah baris {{ $i + 1 }}">
                                    <input name="resep[{{ $i }}][aturan_pakai]" class="field__input" placeholder="Aturan pakai" aria-label="Aturan pakai baris {{ $i + 1 }}">
                                </div>
                            @endfor
                        </fieldset>
                    </div>

                    <div class="dialog__footer">
                        <p class="dialog__footer-hint">Rekam medis tersimpan permanen dan muncul di riwayat pasien.</p>
                        <button type="button" class="btn btn--white btn--md" data-dialog-close>Batal</button>
                        <button type="submit" class="btn btn--primary btn--md">
                            <x-icon name="clipboard-check" :size="16" /> Simpan Rekam Medis
                        </button>
                    </div>
                </form>
            </dialog>
        @endforeach
    @endif

    <aside class="notice">
        <p class="notice__text"><x-icon name="users" :size="14" /> Pemanggilan mengikuti urutan nomor per poli. Antrean yang dipanggil tetapi tidak dikonfirmasi dalam {{ \App\Support\Constants::BATAS_KONFIRMASI_MENIT }} menit dibatalkan otomatis.</p>
        <p>Total antrean hari ini: {{ $total }}</p>
    </aside>
@endsection
