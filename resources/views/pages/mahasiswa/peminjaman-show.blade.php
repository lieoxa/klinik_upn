@extends('layouts.mahasiswa')

@section('title', 'Detail Peminjaman · Klinik UPN "Veteran" Jawa Timur')

@section('content')
<div class="container page">

    <x-page-head
        title="Peminjaman #{{ $peminjaman->nomor }}"
        :subtitle="$peminjaman->alat?->nama ?? 'Alat kesehatan'"
        :eyebrow="'Diajukan ' . $peminjaman->created_at->locale('id')->translatedFormat('l, j F Y · H:i') . ' WIB'"
    >
        <x-slot:actions>
            <a href="{{ route('peminjaman.saya') }}" class="btn btn--white btn--md">
                <x-icon name="arrow-right" :size="16" /> Kembali
            </a>
            @if ($peminjaman->status === \App\Enums\StatusPeminjaman::DIPINJAM)
                <button type="button" class="btn btn--primary btn--md" data-dialog-open="dialog-kembali">
                    <x-icon name="package-check" :size="16" /> Ajukan pengembalian
                </button>
            @endif
        </x-slot:actions>
    </x-page-head>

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

    <div class="content-grid">
        <div class="content-stack">
            <section class="panel" aria-labelledby="detail-alat">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Alat</p>
                        <h2 class="panel__title" id="detail-alat">{{ $peminjaman->alat?->nama ?? 'Alat dihapus' }}</h2>
                        <p class="panel__text">
                            {{ $peminjaman->alat?->kategori?->nama ?? 'Alat kesehatan' }} &middot;
                            Kode {{ $peminjaman->alat?->kode ?? '—' }}
                        </p>
                    </div>
                    <x-status-badge :value="$peminjaman->status" />
                </div>
                <div class="panel__body">
                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="detail-item__label">Jumlah</span>
                            <span class="detail-item__value">{{ $peminjaman->jumlah }} unit</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Tanggal mulai</span>
                            <span class="detail-item__value">{{ $peminjaman->tgl_mulai->locale('id')->translatedFormat('l, j F Y') }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Batas pengembalian</span>
                            <span class="detail-item__value">{{ $peminjaman->tgl_kembali->locale('id')->translatedFormat('l, j F Y') }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Maksimal pinjam</span>
                            <span class="detail-item__value">{{ $peminjaman->alat?->maks_hari ?? '—' }} hari</span>
                        </div>
                        <div class="detail-item" style="grid-column: 1 / -1;">
                            <span class="detail-item__label">Keperluan</span>
                            <span class="detail-item__value detail-item__value--prose">{{ $peminjaman->keperluan }}</span>
                        </div>
                    </div>

                    @if ($peminjaman->status === \App\Enums\StatusPeminjaman::DITOLAK && $peminjaman->alasan_penolakan)
                        <div class="helper-box" style="margin-top: var(--sp-16); border-color: rgba(187, 1, 18, 0.25); background: var(--color-danger-soft); color: var(--color-danger);">
                            <p class="helper-box__title"><x-icon name="ban" :size="14" /> Pengajuan ditolak</p>
                            <p style="padding-top: var(--sp-4);">{{ $peminjaman->alasan_penolakan }}</p>
                        </div>
                    @endif

                    @if ($peminjaman->status === \App\Enums\StatusPeminjaman::DISETUJUI)
                        <div class="notice" style="margin-top: var(--sp-16);">
                            <p class="notice__text">
                                <x-icon name="badge-check" :size="14" />
                                Pengajuan disetujui. Ambil alat di loket klinik dengan menunjukkan KTM.
                            </p>
                        </div>
                    @endif
                </div>
            </section>

            @if ($peminjaman->pengembalian)
                <section class="panel" aria-labelledby="detail-kembali">
                    <div class="panel__header">
                        <div>
                            <p class="panel__eyebrow">Pengembalian</p>
                            <h2 class="panel__title" id="detail-kembali">Status pengembalian</h2>
                            <p class="panel__text">
                                Diajukan {{ $peminjaman->pengembalian->diajukan_pada->locale('id')->translatedFormat('j F Y · H:i') }} WIB
                            </p>
                        </div>
                        @if ($peminjaman->pengembalian->kondisi)
                            <x-status-badge :value="$peminjaman->pengembalian->kondisi" />
                        @else
                            <span class="tag tag--warning">Menunggu verifikasi</span>
                        @endif
                    </div>
                    <div class="panel__body">
                        <div class="detail-grid">
                            <div class="detail-item">
                                <span class="detail-item__label">Kelengkapan alat</span>
                                <span class="detail-item__value">
                                    {{ $peminjaman->pengembalian->kondisi ? ($peminjaman->pengembalian->lengkap ? 'Lengkap' : 'Tidak lengkap') : '—' }}
                                </span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-item__label">Tanggal kembali</span>
                                <span class="detail-item__value">
                                    {{ $peminjaman->pengembalian->tanggal_kembali?->locale('id')->translatedFormat('j F Y') ?? '—' }}
                                </span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-item__label">Denda</span>
                                <span class="detail-item__value {{ $peminjaman->pengembalian->nominal_denda > 0 ? 'detail-item__value--danger' : '' }}">
                                    Rp{{ number_format($peminjaman->pengembalian->nominal_denda ?? 0, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-item__label">Diverifikasi oleh</span>
                                <span class="detail-item__value">{{ $peminjaman->pengembalian->diverifikasiOleh?->nama ?? '—' }}</span>
                            </div>
                            @if ($peminjaman->pengembalian->catatan_mahasiswa)
                                <div class="detail-item" style="grid-column: 1 / -1;">
                                    <span class="detail-item__label">Catatan Anda</span>
                                    <span class="detail-item__value detail-item__value--prose">{{ $peminjaman->pengembalian->catatan_mahasiswa }}</span>
                                </div>
                            @endif
                            @if ($peminjaman->pengembalian->catatan_kerusakan)
                                <div class="detail-item" style="grid-column: 1 / -1;">
                                    <span class="detail-item__label">Catatan petugas</span>
                                    <span class="detail-item__value detail-item__value--prose">{{ $peminjaman->pengembalian->catatan_kerusakan }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
            @endif
        </div>

        <aside class="content-stack">
            <section class="panel is-sticky">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Riwayat status</p>
                        <h2 class="panel__title">Perjalanan pengajuan</h2>
                    </div>
                </div>
                <div class="panel__body">
                    <ol class="timeline">
                        <li class="timeline__item">
                            <span class="timeline__dot" aria-hidden="true"></span>
                            <p class="timeline__time">{{ $peminjaman->created_at->locale('id')->translatedFormat('j M Y · H:i') }}</p>
                            <p class="timeline__title">Pengajuan dikirim</p>
                            <p class="timeline__text">Menunggu verifikasi petugas klinik.</p>
                        </li>
                        @if ($peminjaman->diverifikasi_pada)
                            <li class="timeline__item">
                                <span class="timeline__dot" aria-hidden="true"></span>
                                <p class="timeline__time">{{ $peminjaman->diverifikasi_pada->locale('id')->translatedFormat('j M Y · H:i') }}</p>
                                <p class="timeline__title">{{ $peminjaman->status === \App\Enums\StatusPeminjaman::DITOLAK ? 'Pengajuan ditolak' : 'Pengajuan disetujui' }}</p>
                                <p class="timeline__text">
                                    Oleh {{ $peminjaman->diverifikasiOleh?->nama ?? 'petugas klinik' }}.
                                </p>
                            </li>
                        @endif
                        @if ($peminjaman->diambil_pada)
                            <li class="timeline__item">
                                <span class="timeline__dot" aria-hidden="true"></span>
                                <p class="timeline__time">{{ $peminjaman->diambil_pada->locale('id')->translatedFormat('j M Y · H:i') }}</p>
                                <p class="timeline__title">Alat diserahkan</p>
                                <p class="timeline__text">Status berubah menjadi dipinjam.</p>
                            </li>
                        @endif
                        @if ($peminjaman->pengembalian?->diajukan_pada)
                            <li class="timeline__item">
                                <span class="timeline__dot" aria-hidden="true"></span>
                                <p class="timeline__time">{{ $peminjaman->pengembalian->diajukan_pada->locale('id')->translatedFormat('j M Y · H:i') }}</p>
                                <p class="timeline__title">Pengembalian diajukan</p>
                                <p class="timeline__text">Menunggu pemeriksaan kondisi alat oleh petugas.</p>
                            </li>
                        @endif
                        @if ($peminjaman->pengembalian?->diverifikasi_pada)
                            <li class="timeline__item">
                                <span class="timeline__dot" aria-hidden="true"></span>
                                <p class="timeline__time">{{ $peminjaman->pengembalian->diverifikasi_pada->locale('id')->translatedFormat('j M Y · H:i') }}</p>
                                <p class="timeline__title">Pengembalian diverifikasi</p>
                                <p class="timeline__text">
                                    Kondisi {{ $peminjaman->pengembalian->kondisi?->label() ?? '—' }}.
                                    Denda Rp{{ number_format($peminjaman->pengembalian->nominal_denda ?? 0, 0, ',', '.') }}.
                                </p>
                            </li>
                        @endif
                    </ol>
                </div>
                @if ($peminjaman->status === \App\Enums\StatusPeminjaman::DIPINJAM)
                    <div class="panel__footer">
                        <button type="button" class="btn btn--primary btn--md btn--block" data-dialog-open="dialog-kembali">
                            <x-icon name="package-check" :size="16" /> Ajukan pengembalian
                        </button>
                    </div>
                @endif
            </section>

            <section class="panel">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Bantuan</p>
                        <h2 class="panel__title">Loket alat</h2>
                    </div>
                </div>
                <div class="panel__body">
                    <p>Pengambilan dan pengembalian alat dilayani di loket farmasi Gedung Wahidin lantai 1.</p>
                    <p class="field__help" style="padding-top: var(--sp-8);">
                        Senin–Jumat, {{ \App\Support\Constants::JAM_MULAI }}–{{ \App\Support\Constants::JAM_SELESAI }} WIB.
                    </p>
                </div>
            </section>
        </aside>
    </div>

    @if ($peminjaman->status === \App\Enums\StatusPeminjaman::DIPINJAM)
        <x-dialog-form
            id="dialog-kembali"
            title="Ajukan pengembalian"
            subtitle="Petugas akan memeriksa kondisi alat sebelum pengembalian diselesaikan."
            :action="route('peminjaman.kembali', $peminjaman)"
            submit="Kirim pengajuan"
            hint="Denda dihitung dari keterlambatan dan kondisi alat."
        >
            <div class="detail-grid">
                <div class="detail-item">
                    <span class="detail-item__label">Alat</span>
                    <span class="detail-item__value">{{ $peminjaman->alat?->nama }}</span>
                </div>
                <div class="detail-item">
                    <span class="detail-item__label">Batas kembali</span>
                    <span class="detail-item__value">{{ $peminjaman->tgl_kembali->locale('id')->translatedFormat('j F Y') }}</span>
                </div>
            </div>

            <x-textarea-field
                name="catatan_mahasiswa"
                label="Catatan kondisi alat"
                rows="3"
                placeholder="cth. Alat dikembalikan lengkap, roda kursi roda berfungsi normal."
                help="Opsional. Membantu petugas saat memverifikasi."
            />
        </x-dialog-form>
    @endif
</div>
@endsection
