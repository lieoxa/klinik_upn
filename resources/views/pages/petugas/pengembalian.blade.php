@extends('layouts.petugas')

@section('title', 'Verifikasi Pengembalian · Ruang Kerja Petugas')

@section('content')
    <header class="page-head">
        <div class="page-head__main">
            <div class="page-head__meta">
                <span class="page-head__code">Pengembalian</span>
                <span class="page-head__date">Pemeriksaan kondisi alat dan denda</span>
            </div>
            <h1 class="page-head__title">Verifikasi Pengembalian</h1>
            <p class="page-head__text">
                Periksa kelengkapan dan kondisi alat, lalu verifikasi. Stok bertambah otomatis kecuali alat dinyatakan hilang.
                Denda dihitung dari keterlambatan, kondisi, dan kelengkapan.
            </p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('petugas.peminjaman') }}" class="btn btn--white btn--md">
                <x-icon name="clipboard-check" :size="16" /> Verifikasi peminjaman
            </a>
            <a href="{{ route('petugas.pengembalian') }}" class="btn btn--soft btn--md">
                <x-icon name="refresh" :size="16" /> Muat ulang
            </a>
        </div>
    </header>

    @if (session('status'))
        <div class="notice" role="status">
            <p class="notice__text"><x-icon name="check-circle" :size="14" /> {{ session('status') }}</p>
        </div>
    @endif

    @if ($errors->any())
        <div class="notice" role="alert" style="border-color: rgba(187, 1, 18, 0.3); background: var(--color-danger-soft); color: var(--color-danger);">
            <p class="notice__text"><x-icon name="siren" :size="14" /> {{ $errors->first() }}</p>
        </div>
    @endif

    <section aria-labelledby="menunggu-verifikasi" style="margin-top: var(--sp-24);">
        <div class="panel__header" style="padding-inline: 0; border-bottom: 0;">
            <div>
                <p class="panel__eyebrow">Antrean verifikasi</p>
                <h2 class="panel__title" id="menunggu-verifikasi">Menunggu verifikasi</h2>
                <p class="panel__text">{{ $pending->count() }} pengembalian menunggu diperiksa.</p>
            </div>
        </div>

        @if ($pending->isEmpty())
            <x-empty-state
                title="Tidak ada pengembalian"
                message="Semua pengembalian sudah diverifikasi. Pengajuan baru akan muncul setelah mahasiswa mengajukan pengembalian."
                icon="package-check"
            />
        @else
            @foreach ($pending as $g)
                <article class="verify-card">
                    <div>
                        <div class="verify-card__head">
                            <div>
                                <h3 class="verify-card__title">{{ $g->peminjaman->alat?->nama ?? 'Alat' }} &middot; {{ $g->peminjaman->jumlah }} unit</h3>
                                <p class="verify-card__meta">
                                    {{ $g->peminjaman->peminjam?->nama }} &middot; #{{ $g->peminjaman->nomor }} &middot;
                                    diajukan {{ $g->diajukan_pada?->locale('id')->translatedFormat('j M Y · H:i') }} WIB
                                </p>
                                <p class="verify-card__meta">
                                    Rencana kembali {{ $g->peminjaman->tgl_kembali->locale('id')->translatedFormat('j F Y') }}
                                    @if ($g->peminjaman->tgl_kembali->isPast())
                                        <span class="tag tag--warning" style="margin-left: var(--sp-6);">Terlambat</span>
                                    @endif
                                </p>
                            </div>
                            <x-status-badge value="PENGEMBALIAN_DIAJUKAN" />
                        </div>

                        @if ($g->catatan_mahasiswa)
                            <p class="verify-card__note"><strong>Catatan mahasiswa:</strong> {{ $g->catatan_mahasiswa }}</p>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('petugas.pengembalian.verifikasi', $g) }}" class="verify-form">
                        @csrf
                        <x-select-field
                            name="kondisi"
                            label="Kondisi alat"
                            :value="old('kondisi', \App\Enums\KondisiPengembalian::BAIK->value)"
                            required
                            :options="collect($kondisi)->mapWithKeys(fn ($k) => [$k->value => $k->label()])->all()"
                            :placeholder="null"
                        />
                        <x-select-field
                            name="lengkap"
                            label="Kelengkapan"
                            :value="old('lengkap', '1')"
                            required
                            :options="['1' => 'Lengkap', '0' => 'Tidak lengkap']"
                            :placeholder="null"
                        />
                        <x-field name="tanggal_kembali" label="Tanggal kembali" type="date" :value="old('tanggal_kembali', today()->toDateString())" />
                        <x-textarea-field name="catatan_kerusakan" label="Catatan kerusakan" :value="old('catatan_kerusakan')" rows="2" placeholder="Opsional" :full="true" />

                        <button type="submit" class="btn btn--primary btn--md btn--block">
                            <x-icon name="check-circle" :size="16" /> Verifikasi pengembalian
                        </button>
                    </form>
                </article>
            @endforeach
        @endif
    </section>

    <div class="content-grid">
        <section aria-labelledby="riwayat-verifikasi">
            <div class="panel__header" style="padding-inline: 0; border-bottom: 0;">
                <div>
                    <p class="panel__eyebrow">Arsip</p>
                    <h2 class="panel__title" id="riwayat-verifikasi">Riwayat verifikasi</h2>
                    <p class="panel__text">20 verifikasi terakhir.</p>
                </div>
            </div>

            <div class="manage">
                <div class="manage__scroll">
                    <table class="table table--compact">
                        <thead>
                            <tr>
                                <th scope="col">No.</th>
                                <th scope="col">Peminjam</th>
                                <th scope="col">Alat</th>
                                <th scope="col">Kondisi</th>
                                <th scope="col">Denda</th>
                                <th scope="col">Diverifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($riwayat as $g)
                                <tr>
                                    <td class="table__code">#{{ $g->peminjaman->nomor }}</td>
                                    <td>{{ $g->peminjaman->peminjam?->nama ?? '—' }}</td>
                                    <td>{{ $g->peminjaman->alat?->nama ?? '—' }}</td>
                                    <td><x-status-badge :value="$g->kondisi" /></td>
                                    <td @class(['table__nowrap', 'table__cell-title' => $g->nominal_denda > 0])
                                        style="{{ $g->nominal_denda > 0 ? 'color: var(--color-danger);' : '' }}">
                                        Rp{{ number_format($g->nominal_denda ?? 0, 0, ',', '.') }}
                                    </td>
                                    <td class="table__nowrap">
                                        {{ $g->diverifikasi_pada?->locale('id')->translatedFormat('j M Y') ?? '—' }}
                                        <span class="table__meta" style="display: block;">{{ $g->diverifikasiOleh?->nama }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="table__empty">Belum ada riwayat verifikasi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <aside class="content-stack">
            <section class="panel is-sticky">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Acuan denda</p>
                        <h2 class="panel__title">Tarif berlaku</h2>
                    </div>
                </div>
                <div class="panel__body">
                    <table class="price-table">
                        <tbody>
                            @foreach ($tarif as $t)
                                <tr>
                                    <th scope="row">{{ $t['label'] }}</th>
                                    <td>Rp{{ number_format($t['nilai'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="panel__footer">
                    <p class="panel__text" style="padding: 0;">
                        <x-icon name="siren" :size="12" /> Alat hilang tidak menambah stok kembali.
                    </p>
                </div>
            </section>
        </aside>
    </div>
@endsection
