@extends('layouts.mahasiswa')

@section('title', 'Detail Rekam Medis · Klinik UPN "Veteran" Jawa Timur')

@section('content')
<div class="container page">

    <x-page-head
        title="Rekam medis {{ $rekam->kode }}"
        subtitle="Hasil pemeriksaan, diagnosis, tindakan, dan resep yang dicatat dokter saat kunjungan Anda."
        :eyebrow="$rekam->created_at->locale('id')->translatedFormat('l, j F Y · H:i') . ' WIB'"
    >
        <x-slot:actions>
            <a href="{{ route('riwayat-medis') }}" class="btn btn--white btn--md">
                <x-icon name="arrow-right" :size="16" /> Kembali ke riwayat
            </a>
            <button type="button" class="btn btn--soft btn--md" onclick="window.print()">
                <x-icon name="clipboard" :size="16" /> Cetak
            </button>
        </x-slot:actions>
    </x-page-head>

    <div class="content-grid">
        <div class="content-stack">

            <section class="panel" aria-labelledby="pemeriksaan-title">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Ringkasan kunjungan</p>
                        <h2 class="panel__title" id="pemeriksaan-title">Data pemeriksaan</h2>
                    </div>
                    @if ($rekam->resepItem->isNotEmpty())
                        <x-status-badge value="SELESAI" label="{{ $rekam->resepItem->count() }} resep" />
                    @endif
                </div>
                <div class="panel__body">
                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="detail-item__label">Dokter pemeriksa</span>
                            <span class="detail-item__value">{{ $rekam->dokter->namaLengkap() }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Poli / layanan</span>
                            <span class="detail-item__value">{{ $rekam->antrean?->layanan?->nama ?? $rekam->dokter->layanan?->nama ?? '—' }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Tanggal pemeriksaan</span>
                            <span class="detail-item__value">{{ $rekam->created_at->locale('id')->translatedFormat('j F Y') }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Nomor antrean</span>
                            <span class="detail-item__value">{{ $rekam->antrean?->nomor ?? '—' }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Diagnosis</span>
                            <span class="detail-item__value">{{ $rekam->diagnosis ?: '—' }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Kode ICD</span>
                            <span class="detail-item__value">{{ $rekam->kode_icd ?: '—' }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="panel" aria-labelledby="tanda-vital">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Tanda vital</p>
                        <h2 class="panel__title" id="tanda-vital">Hasil pengukuran</h2>
                    </div>
                </div>
                <div class="panel__body">
                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="detail-item__label">Tekanan darah</span>
                            <span class="detail-item__value">{{ $rekam->tekanan_darah ?: '—' }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Suhu tubuh</span>
                            <span class="detail-item__value">{{ $rekam->suhu ? $rekam->suhu . ' °C' : '—' }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Nadi</span>
                            <span class="detail-item__value">{{ $rekam->nadi ? $rekam->nadi . ' bpm' : '—' }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Berat / tinggi</span>
                            <span class="detail-item__value">
                                {{ $rekam->berat_badan ? $rekam->berat_badan . ' kg' : '—' }} /
                                {{ $rekam->tinggi_badan ? $rekam->tinggi_badan . ' cm' : '—' }}
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Indeks massa tubuh</span>
                            <span class="detail-item__value">{{ $rekam->imt ?: '—' }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Dicatat oleh</span>
                            <span class="detail-item__value">{{ $rekam->dicatatOleh?->nama ?? '—' }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="panel" aria-labelledby="catatan-klinis">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Catatan dokter</p>
                        <h2 class="panel__title" id="catatan-klinis">Anamnesis &amp; tindakan</h2>
                    </div>
                </div>
                <div class="panel__body">
                    <div class="detail-grid" style="grid-template-columns: minmax(0, 1fr);">
                        <div class="detail-item">
                            <span class="detail-item__label">Keluhan</span>
                            <span class="detail-item__value detail-item__value--prose">{{ $rekam->keluhan ?: ($rekam->antrean?->keluhan ?: '—') }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Anamnesis</span>
                            <span class="detail-item__value detail-item__value--prose">{{ $rekam->anamnesis ?: '—' }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Pemeriksaan fisik</span>
                            <span class="detail-item__value detail-item__value--prose">{{ $rekam->pemeriksaan_fisik ?: '—' }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Tindakan</span>
                            <span class="detail-item__value detail-item__value--prose">{{ $rekam->tindakan ?: '—' }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item__label">Catatan tambahan</span>
                            <span class="detail-item__value detail-item__value--prose">{{ $rekam->catatan ?: '—' }}</span>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <aside class="content-stack">
            <section class="panel is-sticky" aria-labelledby="resep-title">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">E-resep</p>
                        <h2 class="panel__title" id="resep-title">Obat yang diresepkan</h2>
                        <p class="panel__text">
                            {{ $rekam->obat_diambil_pada
                                ? 'Diambil ' . $rekam->obat_diambil_pada->locale('id')->translatedFormat('j M Y H:i')
                                : 'Belum diambil di loket farmasi.' }}
                        </p>
                    </div>
                </div>
                <div class="panel__body">
                    @if ($rekam->resepItem->isEmpty())
                        <p class="panel__text">Dokter tidak menuliskan resep obat pada kunjungan ini.</p>
                    @else
                        <ul class="resep-list">
                            @foreach ($rekam->resepItem as $item)
                                <li class="resep-item">
                                    <div>
                                        <p class="resep-item__name">{{ $item->nama_obat }}</p>
                                        <p class="resep-item__meta">
                                            {{ collect([$item->dosis, $item->aturan_pakai])->filter()->implode(' · ') ?: 'Ikuti petunjuk dokter' }}
                                        </p>
                                    </div>
                                    <span class="resep-item__qty">{{ $item->jumlah ?: '—' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <div class="panel__footer">
                    <p class="panel__text" style="padding: 0;">
                        <x-icon name="map-pin" :size="12" /> Loket farmasi Gedung Wahidin lantai 1
                    </p>
                </div>
            </section>

            <section class="panel">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">Bantuan</p>
                        <h2 class="panel__title">Butuh penjelasan?</h2>
                    </div>
                </div>
                <div class="panel__body">
                    <p>Hubungi klinik bila ada resep yang tidak terbaca atau keluhan yang berlanjut setelah pemeriksaan.</p>
                    <p class="field__help" style="padding-top: var(--sp-8);">
                        Telepon <strong>(031) 870 6369</strong> · Ext. Poliklinik 142 / 144
                    </p>
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
