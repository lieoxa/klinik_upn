@extends('layouts.petugas')

@section('title', 'Data Dokter · Ruang Kerja Petugas')

@section('content')
    <header class="page-head">
        <div class="page-head__main">
            <div class="page-head__meta">
                <span class="page-head__code">SDM Medis</span>
                <span class="page-head__date">Master data dokter dan poli</span>
            </div>
            <h1 class="page-head__title">Data Dokter</h1>
            <p class="page-head__text">
                Kelola profil dokter yang praktik di klinik. Dokter nonaktif tidak lagi muncul pada pilihan jadwal
                dan formulir pembuatan janji mahasiswa.
            </p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('petugas.jadwal') }}" class="btn btn--white btn--md">
                <x-icon name="calendar-range" :size="16" /> Jadwal &amp; layanan
            </a>
            <button type="button" class="btn btn--primary btn--md" data-dialog-open="tambah-dokter">
                <x-icon name="plus" :size="16" /> Tambah dokter
            </button>
        </div>
    </header>

    @if (session('status'))
        <div class="notice" role="status">
            <p class="notice__text"><x-icon name="check-circle" :size="14" /> {{ session('status') }}</p>
        </div>
    @endif

    @if ($errors->any() && ! old('_dialog'))
        <div class="notice" role="alert" style="border-color: rgba(187, 1, 18, 0.3); background: var(--color-danger-soft); color: var(--color-danger);">
            <p class="notice__text"><x-icon name="siren" :size="14" /> {{ $errors->first() }}</p>
        </div>
    @endif

    <section class="stat-grid" aria-label="Ringkasan dokter">
        <x-stat-card label="Total dokter" :value="$ringkasan['total']" icon="stethoscope" tone="green" />
        <x-stat-card label="Dokter aktif" :value="$ringkasan['aktif']" icon="badge-check" tone="blue" />
        <x-stat-card label="Spesialisasi" :value="$ringkasan['spesialisasi']" icon="heart-pulse" tone="amber" />
        <x-stat-card label="Sesi jadwal aktif" :value="$ringkasan['jadwal']" icon="calendar-range" tone="green" />
    </section>

    <form class="filter-bar" role="search" method="GET" action="{{ route('petugas.dokter') }}">
        <div class="search" style="flex: 1; min-width: 220px;">
            <x-icon name="search" :size="16" />
            <input class="search__input" type="search" name="q" value="{{ $q }}"
                   placeholder="Cari nama dokter atau spesialisasi…" aria-label="Cari dokter">
        </div>
        @if ($q !== '')
            <a href="{{ route('petugas.dokter') }}" class="btn btn--white btn--sm">Reset</a>
        @endif
    </form>

    <section class="manage" aria-labelledby="tabel-dokter">
        <div class="manage__head">
            <div>
                <h2 class="manage__title" id="tabel-dokter">Daftar dokter</h2>
                <p class="manage__text">{{ $dokter->count() }} dokter ditampilkan. Gunakan Ubah untuk memperbarui profil, Nonaktifkan untuk menonaktifkan.</p>
            </div>
            <button type="button" class="btn btn--primary btn--sm" data-dialog-open="tambah-dokter">
                <x-icon name="plus" :size="14" /> Tambah
            </button>
        </div>

        <div class="manage__scroll">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Nama dokter</th>
                        <th scope="col">Spesialisasi</th>
                        <th scope="col">Poli</th>
                        <th scope="col">SIP</th>
                        <th scope="col">Rating</th>
                        <th scope="col">Jadwal</th>
                        <th scope="col">Status</th>
                        <th scope="col" style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dokter as $d)
                        <tr @class(['row--off' => ! $d->aktif])>
                            <td>
                                <span class="table__cell-title">{{ $d->namaLengkap() }}</span>
                                <span class="table__meta" style="display: block;">{{ $d->pengalaman_tahun }} tahun pengalaman</span>
                            </td>
                            <td>{{ $d->spesialisasi }}</td>
                            <td>{{ $d->layanan?->nama ?? '—' }}</td>
                            <td class="table__code">{{ $d->sip ?: '—' }}</td>
                            <td class="table__nowrap">{{ number_format($d->rating, 1) }} / 5</td>
                            <td class="table__nowrap">
                                {{ $d->jadwal->where('aktif', true)->count() }} sesi
                            </td>
                            <td><x-status-badge :value="$d->aktif ? 'AKTIF' : 'NONAKTIF'" /></td>
                            <td>
                                <div class="table__actions">
                                    <button type="button" class="btn btn--white btn--xs" data-dialog-open="ubah-dokter-{{ $d->id }}">Ubah</button>
                                    @if ($d->aktif)
                                        <button type="button" class="btn btn--ghost btn--xs" style="color: var(--color-danger);" data-dialog-open="off-dokter-{{ $d->id }}">Nonaktifkan</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="table__empty">
                                Tidak ada dokter yang cocok dengan pencarian. <a href="{{ route('petugas.dokter') }}" class="auth__link">Reset</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <x-dialog-form
        id="tambah-dokter"
        title="Tambah dokter"
        subtitle="Dokter baru langsung aktif dan dapat dipilih pada pembuatan jadwal."
        :action="route('petugas.dokter.store')"
        submit="Simpan dokter"
        hint="Rating memakai skala 0–5 dengan satu angka desimal."
        wide
    >
        <div class="form-grid">
            <x-field name="nama" label="Nama tanpa gelar" :value="old('nama')" required placeholder="cth. Larasati" />
            <x-field name="gelar" label="Gelar" :value="old('gelar')" placeholder="cth. S.Farm" help="Opsional, ditampilkan setelah nama." />
            <x-field name="spesialisasi" label="Spesialisasi" :value="old('spesialisasi')" required placeholder="cth. Farmasi Klinis" />
            <x-select-field
                name="layanan_id"
                label="Poli / layanan"
                :value="old('layanan_id')"
                :options="$layanan->pluck('nama', 'id')->all()"
                placeholder="— Pilih poli —"
                help="Opsional. Menentukan poli utama dokter."
            />
            <x-field name="sip" label="Nomor SIP" :value="old('sip')" placeholder="cth. SIP-2024-0112" />
            <x-field name="rating" label="Rating" type="number" :value="old('rating', 5)" required min="0" max="5" step="0.1" />
            <x-field name="pengalaman_tahun" label="Pengalaman (tahun)" type="number" :value="old('pengalaman_tahun', 1)" required min="0" max="80" />
        </div>
    </x-dialog-form>

    @foreach ($dokter as $d)
        <x-dialog-form
            id="ubah-dokter-{{ $d->id }}"
            title="Ubah data dokter"
            :subtitle="$d->namaLengkap()"
            :action="route('petugas.dokter.update', $d)"
            method="PUT"
            submit="Simpan perubahan"
            wide
        >
            <div class="form-grid">
                <x-field style="margin-top: 16px" name="nama" label="Nama tanpa gelar" :value="$d->nama" required />
                <x-field name="gelar" label="Gelar" :value="$d->gelar" />
                <x-field name="spesialisasi" label="Spesialisasi" :value="$d->spesialisasi" required />
                <x-select-field
                    name="layanan_id"
                    label="Poli / layanan"
                    :value="$d->layanan_id"
                    :options="$layanan->pluck('nama', 'id')->all()"
                    placeholder="— Pilih poli —"
                />
                <x-field name="sip" label="Nomor SIP" :value="$d->sip" />
                <x-field name="rating" label="Rating" type="number" :value="$d->rating" required min="0" max="5" step="0.1" />
                <x-field name="pengalaman_tahun" label="Pengalaman (tahun)" type="number" :value="$d->pengalaman_tahun" required min="0" max="80" />
            </div>
        </x-dialog-form>

        @if ($d->aktif)
            <x-confirm-dialog
                :id="'off-dokter-' . $d->id"
                title="Nonaktifkan dokter?"
                :message="$d->namaLengkap() . ' tidak akan tampil pada pilihan jadwal dan formulir pembuatan janji. Jadwal praktik yang sudah ada tetap tersimpan.'"
                :action="route('petugas.dokter.nonaktifkan', $d)"
                submit="Nonaktifkan dokter"
            />
        @endif
    @endforeach
@endsection
