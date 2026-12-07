@extends('layouts.mahasiswa')

@section('title', 'Peminjaman Saya · Klinik UPN "Veteran" Jawa Timur')

@section('content')
<div class="container page">

    <x-page-head
        title="Peminjaman Saya"
        subtitle="Seluruh pengajuan peminjaman alat beserta status verifikasi petugas dan pengembaliannya."
        :eyebrow="$peminjaman->count() . ' pengajuan tercatat'"
    >
        <x-slot:actions>
            <a href="{{ route('peminjaman.formulir') }}" class="btn btn--primary btn--md">
                <x-icon name="box" :size="16" /> Pinjam alat baru
            </a>
        </x-slot:actions>
    </x-page-head>

    @if (session('status'))
        <div class="notice" role="status">
            <p class="notice__text"><x-icon name="check-circle" :size="14" /> {{ session('status') }}</p>
        </div>
    @endif

    <div class="summary-row">
        <div class="summary-tile">
            <p class="summary-tile__label">Menunggu proses</p>
            <p class="summary-tile__value">{{ $hitung['menunggu'] }}</p>
        </div>
        <div class="summary-tile">
            <p class="summary-tile__label">Sedang aktif</p>
            <p class="summary-tile__value">{{ $hitung['aktif'] }}</p>
        </div>
        <div class="summary-tile">
            <p class="summary-tile__label">Selesai dikembalikan</p>
            <p class="summary-tile__value">{{ $hitung['selesai'] }}</p>
        </div>
    </div>

    <section aria-labelledby="daftar-pinjam" style="margin-top: var(--sp-24);">
        <div class="panel__header" style="padding-inline: 0; border-bottom: 0;">
            <div>
                <p class="panel__eyebrow">Riwayat</p>
                <h2 class="panel__title" id="daftar-pinjam">Daftar pengajuan</h2>
            </div>
        </div>

        @if ($peminjaman->isEmpty())
            <x-empty-state
                title="Belum ada peminjaman"
                message="Anda belum pernah mengajukan peminjaman alat. Pilih alat yang tersedia untuk memulai pengajuan."
                icon="boxes"
            >
                <x-slot:action>
                    <a href="{{ route('peminjaman.formulir') }}" class="btn btn--soft btn--md">Lihat alat tersedia</a>
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="manage">
                <div class="manage__scroll">
                    <table class="table">
                        <caption class="table__empty" style="caption-side: top; padding: var(--sp-12) var(--sp-20); text-align: left;">
                            Peminjaman yang sudah disetujui dapat diambil di loket alat dengan menunjukkan KTM.
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col">No.</th>
                                <th scope="col">Alat</th>
                                <th scope="col">Periode</th>
                                <th scope="col">Jumlah</th>
                                <th scope="col">Status</th>
                                <th scope="col" style="text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($peminjaman as $p)
                                <tr>
                                    <td class="table__code">#{{ $p->nomor }}</td>
                                    <td>
                                        <span class="table__cell-title">{{ $p->alat?->nama ?? 'Alat dihapus' }}</span>
                                        <span class="table__meta" style="display: block;">{{ $p->alat?->kode }}</span>
                                    </td>
                                    <td class="table__nowrap">
                                        {{ $p->tgl_mulai->locale('id')->translatedFormat('j M Y') }}
                                        <span class="table__meta" style="display: block;">s.d. {{ $p->tgl_kembali->locale('id')->translatedFormat('j M Y') }}</span>
                                    </td>
                                    <td>{{ $p->jumlah }} unit</td>
                                    <td><x-status-badge :value="$p->status" /></td>
                                    <td>
                                        <div class="table__actions">
                                            <a href="{{ route('peminjaman.show', $p) }}" class="btn btn--white btn--xs">
                                                Detail <x-icon name="arrow-right" :size="12" />
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
</div>
@endsection
