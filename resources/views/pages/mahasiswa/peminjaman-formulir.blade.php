@extends('layouts.mahasiswa')

@section('title', 'Pinjam Alat · Klinik UPN "Veteran" Jawa Timur')

@section('content')
<div class="container page">

    <x-page-head
        title="Peminjaman Alat Kesehatan"
        subtitle="Pilih alat yang tersedia, tentukan periode pinjam, lalu jelaskan keperluannya. Pengajuan diverifikasi petugas sebelum alat dapat diambil."
        :eyebrow="'Langkah 1 dari 3 · Pilih alat · ' . $alat->count() . ' alat tersedia'"
    >
        <x-slot:actions>
            <a href="{{ route('peminjaman.saya') }}" class="btn btn--white btn--md">
                <x-icon name="clipboard-check" :size="16" /> Peminjaman saya
            </a>
        </x-slot:actions>
    </x-page-head>

    <nav class="stepper" aria-label="Tahapan peminjaman alat">
        <span class="stepper__item stepper__item--active" aria-current="step">
            <span class="stepper__num">1</span> Pilih alat
        </span>
        <span class="stepper__sep" aria-hidden="true"></span>
        <span class="stepper__item">
            <span class="stepper__num">2</span> Isi formulir
        </span>
        <span class="stepper__sep" aria-hidden="true"></span>
        <span class="stepper__item">
            <span class="stepper__num">3</span> Verifikasi petugas
        </span>
    </nav>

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

    <form method="POST" action="{{ route('peminjaman.store') }}" id="form-pinjam">
        @csrf

        <div class="content-grid content-grid--wide-aside">

            <div class="content-stack">
                <section class="panel" aria-labelledby="alat-title">
                    <div class="panel__header">
                        <div>
                            <p class="panel__eyebrow">Langkah 1</p>
                            <h2 class="panel__title" id="alat-title">Pilih alat kesehatan</h2>
                            <p class="panel__text">Hanya alat dengan stok tersedia yang dapat dipinjam. Maksimal hari pinjam tercantum pada tiap alat.</p>
                        </div>
                    </div>

                    <div class="panel__body">
                        @if ($alat->isEmpty())
                            <x-empty-state
                                title="Belum ada alat tersedia"
                                message="Semua stok alat sedang dipinjam atau belum terdaftar. Hubungi petugas klinik untuk informasi ketersediaan."
                                icon="boxes"
                            />
                        @else
                            <div class="choice-list" role="radiogroup" aria-labelledby="alat-title">
                                @foreach ($alat as $a)
                                    @php
                                        $terpilih = (string) old('alat_id', $pilih) === (string) $a->id;
                                    @endphp
                                    <label @class(['choice', 'choice--disabled' => $a->stok <= 0])>
                                        <input
                                            type="radio"
                                            name="alat_id"
                                            value="{{ $a->id }}"
                                            class="choice__input"
                                            data-alat
                                            data-nama="{{ $a->nama }}"
                                            data-stok="{{ $a->stok }}"
                                            data-maks="{{ $a->maks_hari }}"
                                            @checked($terpilih)
                                            @if ($a->stok <= 0) disabled @endif
                                            required
                                        >
                                        <span class="choice__mark" aria-hidden="true"></span>
                                        <span class="choice__body">
                                            <span class="choice__title">{{ $a->nama }}</span>
                                            <span class="choice__meta">{{ $a->kategori?->nama ?? 'Alat kesehatan' }} &middot; Kode {{ $a->kode }}</span>
                                            <span class="choice__meta">{{ \Illuminate\Support\Str::limit($a->deskripsi, 110) }}</span>
                                            <span class="choice__tags">
                                                <span class="tag">Maks {{ $a->maks_hari }} hari</span>
                                                <span @class(['tag', 'tag--warning' => $a->stok <= 2])>Stok {{ $a->stok }}</span>
                                            </span>
                                        </span>
                                        <span class="choice__aside">
                                            <span class="choice__price">Gratis</span>
                                            <span class="choice__stock">{{ $a->stok }} unit</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>

                <section class="panel" aria-labelledby="formulir-title">
                    <div class="panel__header">
                        <div>
                            <p class="panel__eyebrow">Langkah 2</p>
                            <h2 class="panel__title" id="formulir-title">Detail peminjaman</h2>
                            <p class="panel__text">Periode pinjam dihitung per hari kalender. Keterlambatan pengembalian dikenakan denda.</p>
                        </div>
                    </div>

                    <div class="panel__body">
                        <div class="form-grid">
                            <x-field
                                name="tgl_mulai"
                                label="Tanggal mulai"
                                type="date"
                                :value="old('tgl_mulai', today()->toDateString())"
                                required
                            />
                            <x-field
                                name="tgl_kembali"
                                label="Tanggal kembali"
                                type="date"
                                :value="old('tgl_kembali', today()->addDay()->toDateString())"
                                required
                                help="Tidak boleh melebihi batas maksimal hari alat."
                            />
                            <x-field
                                name="jumlah"
                                label="Jumlah unit"
                                type="number"
                                :value="old('jumlah', 1)"
                                required
                                min="1"
                                help="Sesuaikan dengan stok yang tersedia."
                            />
                            <div class="field">
                                <label class="field__label" for="f-alat-terpilih">Alat terpilih</label>
                                <input
                                    id="f-alat-terpilih"
                                    type="text"
                                    class="field__input"
                                    value="—"
                                    readonly
                                    aria-live="polite"
                                    data-alat-terpilih
                                >
                            </div>
                            <x-textarea-field
                                name="keperluan"
                                label="Keperluan peminjaman"
                                :value="old('keperluan')"
                                rows="3"
                                required
                                placeholder="cth. Digunakan untuk praktikum keperawatan di Lab Kesehatan."
                                help="Minimal 5 karakter. Jelaskan kegiatan dan lokasi penggunaan."
                            />
                        </div>
                    </div>

                    <div class="panel__footer">
                        <p class="panel__text" style="padding: 0;">
                            <x-icon name="shield-check" :size="12" /> Data pengajuan diverifikasi petugas klinik.
                        </p>
                        <div class="panel__footer-actions">
                            <button type="submit" class="btn btn--primary btn--md" id="tombol-ajukan" @if ($alat->isEmpty()) disabled @endif>
                                <x-icon name="box" :size="16" /> Ajukan peminjaman
                            </button>
                        </div>
                    </div>
                </section>
            </div>

            <aside class="content-stack">
                <section class="panel is-sticky" aria-labelledby="aturan-title">
                    <div class="panel__header">
                        <div>
                            <p class="panel__eyebrow">Langkah 3</p>
                            <h2 class="panel__title" id="aturan-title">Aturan &amp; denda</h2>
                            <p class="panel__text">Denda dihitung saat petugas memverifikasi pengembalian.</p>
                        </div>
                    </div>
                    <div class="panel__body">
                        <table class="price-table">
                            <caption class="field__help" style="text-align: left; padding-bottom: var(--sp-8);">Tarif denda peminjaman</caption>
                            <tbody>
                                <tr><th scope="row">Terlambat per hari</th><td>Rp{{ number_format(\App\Support\Constants::DENDA_PER_HARI, 0, ',', '.') }}</td></tr>
                                <tr><th scope="row">Rusak ringan</th><td>Rp{{ number_format(\App\Support\Constants::DENDA_RUSAK_RINGAN, 0, ',', '.') }}</td></tr>
                                <tr><th scope="row">Rusak berat</th><td>Rp{{ number_format(\App\Support\Constants::DENDA_RUSAK_BERAT, 0, ',', '.') }}</td></tr>
                                <tr><th scope="row">Hilang</th><td>Rp{{ number_format(\App\Support\Constants::DENDA_HILANG, 0, ',', '.') }}</td></tr>
                                <tr><th scope="row">Tidak lengkap</th><td>Rp{{ number_format(\App\Support\Constants::DENDA_TIDAK_LENGKAP, 0, ',', '.') }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                @if ($aktifSaya->isNotEmpty())
                    <section class="panel">
                        <div class="panel__header">
                            <div>
                                <p class="panel__eyebrow">Sedang berjalan</p>
                                <h2 class="panel__title">Peminjaman aktif Anda</h2>
                            </div>
                        </div>
                        <div class="panel__body">
                            <ul class="resep-list">
                                @foreach ($aktifSaya as $p)
                                    <li class="resep-item">
                                        <div>
                                            <p class="resep-item__name">{{ $p->alat?->nama ?? 'Alat' }}</p>
                                            <p class="resep-item__meta">
                                                {{ $p->jumlah }} unit &middot;
                                                {{ $p->tgl_mulai->locale('id')->translatedFormat('j M') }}–{{ $p->tgl_kembali->locale('id')->translatedFormat('j M') }}
                                            </p>
                                        </div>
                                        <x-status-badge :value="$p->status" />
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="panel__footer">
                            <a href="{{ route('peminjaman.saya') }}" class="btn btn--white btn--md btn--block">
                                <x-icon name="arrow-right" :size="16" /> Lihat semua peminjaman
                            </a>
                        </div>
                    </section>
                @else
                    <section class="panel">
                        <div class="panel__header">
                            <div>
                                <p class="panel__eyebrow">Belum ada</p>
                                <h2 class="panel__title">Peminjaman aktif</h2>
                            </div>
                        </div>
                        <div class="panel__body">
                            <p class="panel__text">Anda belum memiliki peminjaman yang sedang berjalan. Pengajuan pertama akan tampil di sini.</p>
                        </div>
                    </section>
                @endif
            </aside>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
// Sinkronkan kartu "Alat terpilih" dan batas jumlah dengan radio yang aktif.
(() => {
  const form = document.getElementById('form-pinjam');
  if (!form) return;

  const label = form.querySelector('[data-alat-terpilih]');
  const jumlah = form.querySelector('[name="jumlah"]');
  const mulai = form.querySelector('[name="tgl_mulai"]');
  const kembali = form.querySelector('[name="tgl_kembali"]');
  const tombol = document.getElementById('tombol-ajukan');

  const sinkron = () => {
    const radio = form.querySelector('[name="alat_id"]:checked');

    if (label) {
      label.value = radio ? `${radio.dataset.nama} · stok ${radio.dataset.stok} · maks ${radio.dataset.maks} hari` : '—';
    }

    if (radio && jumlah) {
      jumlah.max = radio.dataset.stok;
      if (Number(jumlah.value) > Number(radio.dataset.stok)) jumlah.value = radio.dataset.stok;
    }

    if (mulai && kembali && mulai.value) {
      // Batas tanggal kembali mengikuti maks hari alat, bukan hanya validasi server.
      const batas = new Date(mulai.value);
      batas.setDate(batas.getDate() + Number(radio?.dataset.maks || 30));
      kembali.max = batas.toISOString().slice(0, 10);
    }

    if (tombol) tombol.disabled = !radio;
  };

  form.addEventListener('change', sinkron);
  form.addEventListener('input', sinkron);
  sinkron();
})();
</script>
@endpush
