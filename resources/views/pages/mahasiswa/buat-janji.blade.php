@extends('layouts.mahasiswa')

@section('title', 'Buat Janji · Klinik UPN "Veteran" Jawa Timur')

@section('content')
<div class="container page">

    <x-page-head
        title="Buat Janji Pemeriksaan"
        subtitle="Pilih poli dan dokter, tentukan jam sesi, lalu tuliskan keluhan Anda. Nomor antrean terbit setelah formulir dikirim."
        :meta="null"
        eyebrow="Langkah 1 dari 3 · Pilih jadwal"
    >
        <x-slot:actions>
            <a href="{{ route('jadwal-dokter') }}" class="btn btn--white btn--md">
                <x-icon name="calendar-days" :size="16" /> Lihat semua jadwal
            </a>
        </x-slot:actions>
    </x-page-head>

    <nav class="stepper" aria-label="Tahapan pembuatan janji">
        <span class="stepper__item stepper__item--active" aria-current="step">
            <span class="stepper__num">1</span> Pilih jadwal
        </span>
        <span class="stepper__sep" aria-hidden="true"></span>
        <span class="stepper__item">
            <span class="stepper__num">2</span> Data keluhan
        </span>
        <span class="stepper__sep" aria-hidden="true"></span>
        <span class="stepper__item">
            <span class="stepper__num">3</span> Nomor antrean
        </span>
    </nav>

    @if ($errors->any())
        <div class="auth__alert" role="alert" style="margin-top: var(--sp-20);">
            <x-icon name="siren" :size="16" />
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('buat-janji.store') }}" id="form-janji">
        @csrf

        <div class="content-grid content-grid--wide-aside">

            <div class="content-stack">

                <section class="panel" aria-labelledby="jadwal-title">
                    <div class="panel__header">
                        <div>
                            <p class="panel__eyebrow">Langkah 1</p>
                            <h2 class="panel__title" id="jadwal-title">Pilih dokter dan jam praktik</h2>
                            <p class="panel__text">Jadwal yang tampil adalah jadwal aktif. Kuota menunjukkan sisa slot pada tanggal praktik berikutnya.</p>
                        </div>
                    </div>

                    <div class="panel__body">
                        @if ($jadwal->isEmpty())
                            <x-empty-state
                                title="Belum ada jadwal aktif"
                                message="Petugas belum membuka jadwal praktik. Silakan cek kembali nanti."
                                icon="calendar-days"
                            />
                        @else
                            <div class="choice-list" role="radiogroup" aria-labelledby="jadwal-title">
                                @foreach ($jadwal as $j)
                                    @php
                                        $terpilih = (string) old('jadwal_id', $pilih) === (string) $j->id;
                                    @endphp
                                    <label @class(['choice', 'choice--disabled' => $j->kuota <= 0])>
                                        <input
                                            type="radio"
                                            name="jadwal_id"
                                            value="{{ $j->id }}"
                                            class="choice__input"
                                            @checked($terpilih)
                                            @if ($j->kuota <= 0) disabled @endif
                                            required
                                        >
                                        <span class="choice__mark" aria-hidden="true"></span>
                                        <span class="choice__body">
                                            <span class="choice__title">{{ $j->dokter->namaLengkap() }}</span>
                                            <span class="choice__meta">
                                                {{ $j->layanan->nama }} &middot; {{ $j->ruang }} &middot; {{ $j->hari->label() }},
                                                {{ $j->jam_mulai }}–{{ $j->jam_selesai }} WIB
                                            </span>
                                            <span class="choice__tags">
                                                <span class="tag">{{ $j->layanan->kode_antrean }}-NNN</span>
                                                <span @class(['tag', 'tag--warning' => $j->kuota <= 3])>
                                                    Sisa {{ $j->kuota }} slot
                                                </span>
                                                <span class="tag">{{ $j->dokter->spesialisasi }}</span>
                                            </span>
                                        </span>
                                        <span class="choice__aside">
                                            <span class="choice__price">Gratis</span>
                                            <span class="choice__stock">Sivitas UPN</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>

                <section class="panel" aria-labelledby="keluhan-title">
                    <div class="panel__header">
                        <div>
                            <p class="panel__eyebrow">Langkah 2</p>
                            <h2 class="panel__title" id="keluhan-title">Ceritakan keluhan Anda</h2>
                            <p class="panel__text">Tuliskan gejala utama dan sudah berapa lama dirasakan. Catatan ini dibaca dokter sebelum pemeriksaan.</p>
                        </div>
                    </div>

                    <div class="panel__body">
                        <x-textarea-field
                            name="keluhan"
                            label="Keluhan utama"
                            :value="old('keluhan')"
                            rows="4"
                            required
                            placeholder="cth. Demam tiga hari disertai batuk kering dan nyeri tenggorokan."
                            help="Minimal 5 karakter. Maksimal 1000 karakter."
                        />
                    </div>
                </section>
            </div>

            <aside class="panel is-sticky" aria-labelledby="ringkasan-title">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Langkah 3</p>
                        <h2 class="panel__title" id="ringkasan-title">Ringkasan janji temu</h2>
                    </div>
                </div>

                <div class="panel__body">
                    <div class="ticket__rows">
                        <div class="ticket__row">
                            <span class="ticket__label">Pasien</span>
                            <span class="ticket__value">{{ auth()->user()->nama }}</span>
                        </div>
                        <div class="ticket__row">
                            <span class="ticket__label">NIM</span>
                            <span class="ticket__value">{{ auth()->user()->nim_nip }}</span>
                        </div>
                        <div class="ticket__row">
                            <span class="ticket__label">Biaya</span>
                            <span class="ticket__value">Rp0</span>
                        </div>
                        <div class="ticket__row">
                            <span class="ticket__label">Nomor antrean</span>
                            <span class="ticket__value">Terbit setelah dikirim</span>
                        </div>
                    </div>

                    <div class="notice" style="margin-top: var(--sp-16);">
                        <p class="notice__text">
                            <x-icon name="clock" :size="14" />
                            Datang 10 menit sebelum jam sesi. Antrean dipanggil sesuai urutan nomor.
                        </p>
                    </div>
                </div>

                <div class="panel__footer">
                    <div class="panel__footer-actions" style="width: 100%; flex-direction: column;">
                        <button type="submit" class="btn btn--primary btn--lg btn--block" id="tombol-lanjut">
                            Lanjutkan <x-icon name="arrow-right" :size="16" />
                        </button>
                        <p class="field__help" id="petunjuk-lanjut" style="text-align: center;">
                            Pilih dokter dan jam sesi dulu, lalu tulis keluhan Anda.
                        </p>
                    </div>
                </div>
            </aside>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
// Tombol "Lanjutkan" aktif hanya setelah jadwal dipilih dan keluhan diisi.
// Ini mengganti tombol mati tanpa petunjuk: sekarang selalu ada alasan yang tampil.
(() => {
  const form = document.getElementById('form-janji');
  if (!form) return;

  const tombol = document.getElementById('tombol-lanjut');
  const petunjuk = document.getElementById('petunjuk-lanjut');
  const keluhan = form.querySelector('[name="keluhan"]');

  const cek = () => {
    const jadwal = form.querySelector('[name="jadwal_id"]:checked');
    const teks = keluhan ? keluhan.value.trim() : '';

    let alasan = '';
    if (!jadwal) alasan = 'Pilih dokter dan jam sesi dulu.';
    else if (teks.length < 5) alasan = 'Tuliskan keluhan minimal 5 karakter.';

    tombol.disabled = alasan !== '';
    petunjuk.textContent = alasan || 'Siap dikirim. Nomor antrean terbit setelah Anda menekan Lanjutkan.';
  };

  form.addEventListener('change', cek);
  form.addEventListener('input', cek);
  cek();
})();
</script>
@endpush
