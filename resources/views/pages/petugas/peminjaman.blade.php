@extends('layouts.petugas')

@section('title', 'Verifikasi Peminjaman · Ruang Kerja Petugas')

@section('content')
    <header class="page-head">
        <div class="page-head__main">
            <div class="page-head__meta">
                <span class="page-head__code">Peminjaman</span>
                <span class="page-head__date">Verifikasi pengajuan dan serah terima alat</span>
            </div>
            <h1 class="page-head__title">Verifikasi Peminjaman</h1>
            <p class="page-head__text">
                Setujui pengajuan untuk memotong stok, atau tolak dengan alasan yang jelas. Setelah alat diserahkan,
                status berubah menjadi dipinjam dan mahasiswa dapat mengajukan pengembalian.
            </p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('petugas.pengembalian') }}" class="btn btn--white btn--md">
                <x-icon name="package-check" :size="16" /> Verifikasi pengembalian
            </a>
            <a href="{{ route('petugas.peminjaman') }}" class="btn btn--soft btn--md">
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

    <section class="stat-grid" aria-label="Ringkasan peminjaman">
        <x-stat-card label="Menunggu persetujuan" :value="$ringkasan['diajukan']" icon="clock" tone="amber" />
        <x-stat-card label="Siap diambil" :value="$ringkasan['disetujui']" icon="badge-check" tone="blue" />
        <x-stat-card label="Sedang dipinjam" :value="$ringkasan['dipinjam']" icon="box" tone="green" />
        <x-stat-card label="Terlambat kembali" :value="$ringkasan['terlambat']" icon="siren" tone="red" />
    </section>

    <nav class="filter-bar" aria-label="Filter status peminjaman">
        <div class="filter-bar__group">
            @foreach ($tab as $t)
                <a href="{{ route('petugas.peminjaman', array_filter(['status' => $t['slug']])) }}"
                   @class(['chip', 'chip--solid' => ($status ?? null) === $t['slug']])
                   @if (($status ?? null) === $t['slug']) aria-current="true" @endif>
                    {{ $t['label'] }} ({{ $t['count'] }})
                </a>
            @endforeach
        </div>
    </nav>

    <section class="manage" aria-labelledby="tabel-peminjaman">
        <div class="manage__head">
            <div>
                <h2 class="manage__title" id="tabel-peminjaman">Daftar pengajuan</h2>
                <p class="manage__text">{{ $daftar->count() }} data ditampilkan.</p>
            </div>
        </div>

        <div class="manage__scroll">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">No.</th>
                        <th scope="col">Peminjam</th>
                        <th scope="col">Alat</th>
                        <th scope="col">Periode</th>
                        <th scope="col">Status</th>
                        <th scope="col" style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftar as $p)
                        <tr>
                            <td class="table__code">#{{ $p->nomor }}</td>
                            <td>
                                <span class="table__cell-title">{{ $p->peminjam?->nama ?? '—' }}</span>
                                <span class="table__meta" style="display: block;">{{ $p->peminjam?->nim_nip }}</span>
                            </td>
                            <td>
                                <span>{{ $p->alat?->nama ?? 'Alat dihapus' }}</span>
                                <span class="table__meta" style="display: block;">{{ $p->jumlah }} unit</span>
                            </td>
                            <td class="table__nowrap">
                                {{ $p->tgl_mulai->locale('id')->translatedFormat('j M Y') }}
                                <span class="table__meta" style="display: block;">s.d. {{ $p->tgl_kembali->locale('id')->translatedFormat('j M Y') }}</span>
                            </td>
                            <td>
                                <x-status-badge :value="$p->status" />
                                @if ($p->status === \App\Enums\StatusPeminjaman::DITOLAK && $p->alasan_penolakan)
                                    <span class="table__meta" style="display: block;">{{ \Illuminate\Support\Str::limit($p->alasan_penolakan, 60) }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="table__actions">
                                    @if ($p->status === \App\Enums\StatusPeminjaman::DIAJUKAN)
                                        <form method="POST" action="{{ route('petugas.peminjaman.setujui', $p) }}">
                                            @csrf
                                            <button type="submit" class="btn btn--primary btn--xs">Setujui</button>
                                        </form>
                                        <button type="button" class="btn btn--white btn--xs" data-dialog-open="tolak-{{ $p->id }}">Tolak</button>
                                    @elseif ($p->status === \App\Enums\StatusPeminjaman::DISETUJUI)
                                        <form method="POST" action="{{ route('petugas.peminjaman.ambil', $p) }}">
                                            @csrf
                                            <button type="submit" class="btn btn--primary btn--xs">Serahkan alat</button>
                                        </form>
                                    @else
                                        <span class="table__meta">Tidak ada aksi</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="table__empty">
                                Tidak ada peminjaman pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @foreach ($daftar as $p)
        @if ($p->status === \App\Enums\StatusPeminjaman::DIAJUKAN)
            <x-dialog-form
                :id="'tolak-' . $p->id"
                title="Tolak peminjaman #{{ $p->nomor }}"
                :subtitle="$p->peminjam?->nama . ' · ' . $p->alat?->nama"
                :action="route('petugas.peminjaman.tolak', $p)"
                submit="Tolak pengajuan"
                hint="Alasan penolakan dikirim sebagai notifikasi ke mahasiswa."
            >
                <x-textarea-field
                    name="alasan_penolakan"
                    label="Alasan penolakan"
                    :value="old('alasan_penolakan')"
                    rows="3"
                    required
                    placeholder="cth. Alat sedang digunakan untuk kegiatan klinik hingga pekan depan."
                    help="Minimal 5 karakter."
                />
            </x-dialog-form>
        @endif
    @endforeach
@endsection
