@extends('layouts.petugas')

@section('title', 'Data Alat & Stok · Ruang Kerja Petugas')

@section('content')
    <header class="page-head">
        <div class="page-head__main">
            <div class="page-head__meta">
                <span class="page-head__code">Inventaris</span>
                <span class="page-head__date">Master data alat kesehatan klinik</span>
            </div>
            <h1 class="page-head__title">Data Alat &amp; Stok</h1>
            <p class="page-head__text">
                Kelola daftar alat yang dapat dipinjam mahasiswa. Stok tersedia berkurang otomatis saat pengajuan disetujui
                dan kembali setelah pengembalian diverifikasi.
            </p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('petugas.peminjaman') }}" class="btn btn--white btn--md">
                <x-icon name="clipboard-check" :size="16" /> Verifikasi peminjaman
            </a>
            <button type="button" class="btn btn--primary btn--md" data-dialog-open="tambah-alat">
                <x-icon name="plus" :size="16" /> Tambah alat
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

    <section class="stat-grid" aria-label="Ringkasan inventaris">
        <x-stat-card label="Jenis alat" :value="$ringkasan['jenis']" icon="boxes" tone="green" />
        <x-stat-card label="Alat aktif" :value="$ringkasan['aktif']" icon="check-circle" tone="blue" />
        <x-stat-card label="Total stok tersedia" :value="$ringkasan['stok']" icon="package-check" tone="amber" />
        <x-stat-card label="Stok menipis (≤1)" :value="$ringkasan['rendah']" icon="siren" tone="red" />
    </section>

    <form class="filter-bar" role="search" method="GET" action="{{ route('petugas.alat') }}">
        <div class="search" style="flex: 1; min-width: 220px;">
            <x-icon name="search" :size="16" />
            <input class="search__input" type="search" name="q" value="{{ $q }}"
                   placeholder="Cari kode atau nama alat…" aria-label="Cari alat">
        </div>
        <div class="filter-bar__group">
            <a href="{{ route('petugas.alat', array_filter(['q' => $q])) }}"
               @class(['chip', 'chip--solid' => ! $kategoriId])>Semua kategori</a>
            @foreach ($kategori as $k)
                <a href="{{ route('petugas.alat', array_filter(['kategori' => $k->id, 'q' => $q])) }}"
                   @class(['chip', 'chip--solid' => $kategoriId === $k->id])>{{ $k->nama }}</a>
            @endforeach
        </div>
    </form>

    <section class="manage" aria-labelledby="tabel-alat">
        <div class="manage__head">
            <div>
                <h2 class="manage__title" id="tabel-alat">Daftar alat</h2>
                <p class="manage__text">{{ $alat->count() }} alat ditampilkan. Gunakan Ubah untuk memperbarui data, Nonaktifkan untuk menghentikan peminjaman.</p>
            </div>
            <button type="button" class="btn btn--primary btn--sm" data-dialog-open="tambah-alat">
                <x-icon name="plus" :size="14" /> Tambah
            </button>
        </div>

        <div class="manage__scroll">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Kode</th>
                        <th scope="col">Nama alat</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Stok</th>
                        <th scope="col">Maks pinjam</th>
                        <th scope="col">Status</th>
                        <th scope="col" style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($alat as $a)
                        @php
                            $rasio = $a->stok_total > 0 ? min(100, (int) round($a->stok / $a->stok_total * 100)) : 0;
                            $kelasMeter = $a->stok <= 0 ? 'meter__fill--out' : ($a->stok <= 1 ? 'meter__fill--low' : '');
                        @endphp
                        <tr @class(['row--off' => ! $a->aktif])>
                            <td class="table__code">{{ $a->kode }}</td>
                            <td>
                                <span class="table__cell-title">{{ $a->nama }}</span>
                                <span class="cell-desc">{{ \Illuminate\Support\Str::limit($a->deskripsi, 90) }}</span>
                            </td>
                            <td>{{ $a->kategori?->nama ?? '—' }}</td>
                            <td>
                                <span class="cell-inline">{{ $a->stok }} / {{ $a->stok_total }}</span>
                                <span class="meter" aria-hidden="true"><span @class(['meter__fill', $kelasMeter]) style="width: {{ $rasio }}%;"></span></span>
                            </td>
                            <td class="table__nowrap">{{ $a->maks_hari }} hari</td>
                            <td><x-status-badge :value="$a->aktif ? 'AKTIF' : 'NONAKTIF'" /></td>
                            <td>
                                <div class="table__actions">
                                    <button type="button" class="btn btn--white btn--xs" data-dialog-open="ubah-alat-{{ $a->id }}">Ubah</button>
                                    @if ($a->aktif)
                                        <button type="button" class="btn btn--ghost btn--xs" style="color: var(--color-danger);" data-dialog-open="off-alat-{{ $a->id }}">Nonaktifkan</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="table__empty">
                                Tidak ada alat yang cocok dengan filter. <a href="{{ route('petugas.alat') }}" class="auth__link">Reset filter</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Dialog Tambah --}}
    <x-dialog-form
        id="tambah-alat"
        title="Tambah alat"
        subtitle="Alat baru langsung aktif dengan stok tersedia sama dengan stok total."
        :action="route('petugas.alat.store')"
        submit="Simpan alat"
        hint="Kode alat harus unik, contoh M-13."
        wide
    >
        <div class="form-grid">
            <x-field name="kode" label="Kode alat" :value="old('kode')" required placeholder="M-13" help="Format M-00 atau M-000." />
            <x-field name="nama" label="Nama alat" :value="old('nama')" required placeholder="cth. Kursi roda lipat" />
            <x-select-field
                name="kategori_id"
                label="Kategori"
                :value="old('kategori_id')"
                required
                :options="$kategori->pluck('nama', 'id')->all()"
                placeholder="— Pilih kategori —"
            />
            <x-field name="stok_total" label="Stok total" type="number" :value="old('stok_total', 1)" required min="0" />
            <x-field name="maks_hari" label="Maksimal hari pinjam" type="number" :value="old('maks_hari', 3)" required min="1" max="30" />
            <x-textarea-field
                name="deskripsi"
                label="Deskripsi alat"
                :value="old('deskripsi')"
                rows="3"
                required
                placeholder="Jelaskan fungsi dan kelengkapan alat."
                help="Minimal 10 karakter."
            />
        </div>
    </x-dialog-form>

    {{-- Dialog Ubah per alat --}}
    @foreach ($alat as $a)
        <x-dialog-form
            id="ubah-alat-{{ $a->id }}"
            title="Ubah alat"
            :subtitle="$a->nama . ' · ' . $a->kode"
            :action="route('petugas.alat.update', $a)"
            method="PUT"
            submit="Simpan perubahan"
            hint="Perubahan stok total menyesuaikan stok tersedia."
            wide
        >
            <div class="form-grid">
                <x-field name="kode" label="Kode alat" :value="$a->kode" required help="Format M-00 atau M-000." />
                <x-field name="nama" label="Nama alat" :value="$a->nama" required />
                <x-select-field
                    name="kategori_id"
                    label="Kategori"
                    :value="$a->kategori_id"
                    required
                    :options="$kategori->pluck('nama', 'id')->all()"
                    placeholder="— Pilih kategori —"
                />
                <x-field name="stok_total" label="Stok total" type="number" :value="$a->stok_total" required min="0" :help="'Stok tersedia saat ini: ' . $a->stok" />
                <x-field name="maks_hari" label="Maksimal hari pinjam" type="number" :value="$a->maks_hari" required min="1" max="30" />
                <x-textarea-field name="deskripsi" label="Deskripsi alat" :value="$a->deskripsi" rows="3" required />
            </div>
        </x-dialog-form>

        @if ($a->aktif)
            <x-confirm-dialog
                :id="'off-alat-' . $a->id"
                title="Nonaktifkan alat?"
                :message="$a->nama . ' (' . $a->kode . ') tidak akan muncul pada formulir peminjaman. Data dan riwayat peminjaman tetap tersimpan.'"
                :action="route('petugas.alat.nonaktifkan', $a)"
                submit="Nonaktifkan alat"
            />
        @endif
    @endforeach
@endsection
