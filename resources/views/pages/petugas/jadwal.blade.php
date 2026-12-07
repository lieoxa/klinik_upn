@extends('layouts.petugas')

@section('title', 'Jadwal & Layanan · Ruang Kerja Petugas')

@section('content')
    <header class="page-head">
        <div class="page-head__main">
            <div class="page-head__meta">
                <span class="page-head__code">Operasional</span>
                <span class="page-head__date">Jadwal praktik mingguan &amp; master layanan</span>
            </div>
            <h1 class="page-head__title">Jadwal &amp; Layanan</h1>
            <p class="page-head__text">
                Atur poli yang tersedia dan sesi praktik dokter. Sesi aktif langsung muncul pada halaman jadwal
                mahasiswa dan dapat dipilih saat membuat janji.
            </p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('petugas.dokter') }}" class="btn btn--white btn--md">
                <x-icon name="stethoscope" :size="16" /> Data dokter
            </a>
            <button type="button" class="btn btn--primary btn--md" data-dialog-open="tambah-jadwal">
                <x-icon name="plus" :size="16" /> Tambah jadwal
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

    <section class="stat-grid" aria-label="Ringkasan jadwal">
        <x-stat-card label="Sesi jadwal" :value="$ringkasan['jadwal']" icon="calendar-range" tone="green" />
        <x-stat-card label="Sesi aktif" :value="$ringkasan['jadwal_aktif']" icon="check-circle" tone="blue" />
        <x-stat-card label="Layanan" :value="$ringkasan['layanan']" icon="heart-pulse" tone="amber" />
        <x-stat-card label="Total kuota aktif" :value="$ringkasan['kuota']" icon="users" tone="green" />
    </section>

    {{-- ================= LAYANAN ================= --}}
    <section class="manage" aria-labelledby="tabel-layanan">
        <div class="manage__head">
            <div>
                <h2 class="manage__title" id="tabel-layanan">Layanan / poli</h2>
                <p class="manage__text">Kode antrean dipakai sebagai awalan nomor, misalnya F-001 untuk poli Fisioterapi.</p>
            </div>
            <button type="button" class="btn btn--primary btn--sm" data-dialog-open="tambah-layanan">
                <x-icon name="plus" :size="14" /> Tambah layanan
            </button>
        </div>

        <div class="manage__scroll">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Kode</th>
                        <th scope="col">Nama layanan</th>
                        <th scope="col">Urutan</th>
                        <th scope="col">Dokter</th>
                        <th scope="col">Status</th>
                        <th scope="col" style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($layanan as $l)
                        <tr @class(['row--off' => ! $l->aktif])>
                            <td class="table__code">{{ $l->kode_antrean }}</td>
                            <td>
                                <span class="table__cell-title">{{ $l->nama }}</span>
                                <span class="cell-desc">{{ \Illuminate\Support\Str::limit($l->deskripsi, 90) ?: '—' }}</span>
                            </td>
                            <td>{{ $l->urutan }}</td>
                            <td>{{ $l->dokter->count() }} dokter</td>
                            <td><x-status-badge :value="$l->aktif ? 'AKTIF' : 'NONAKTIF'" /></td>
                            <td>
                                <div class="table__actions">
                                    <button type="button" class="btn btn--white btn--xs" data-dialog-open="ubah-layanan-{{ $l->id }}">Ubah</button>
                                    @if ($l->aktif)
                                        <button type="button" class="btn btn--ghost btn--xs" style="color: var(--color-danger);" data-dialog-open="off-layanan-{{ $l->id }}">Nonaktifkan</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table__empty">Belum ada layanan. Tambahkan layanan terlebih dahulu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- ================= JADWAL ================= --}}
    <section style="margin-top: var(--sp-24);" aria-labelledby="tabel-jadwal">
        <div class="panel__header" style="padding-inline: 0; border-bottom: 0;">
            <div>
                <p class="panel__eyebrow">Sesi praktik</p>
                <h2 class="panel__title" id="tabel-jadwal">Jadwal praktik mingguan</h2>
                <p class="panel__text">{{ $ringkasan['jadwal_aktif'] }} sesi aktif dari {{ $ringkasan['jadwal'] }} sesi terdaftar.</p>
            </div>
            <button type="button" class="btn btn--primary btn--sm" data-dialog-open="tambah-jadwal">
                <x-icon name="plus" :size="14" /> Tambah jadwal
            </button>
        </div>

        @if ($jadwal->isEmpty())
            <x-empty-state
                title="Belum ada jadwal praktik"
                message="Tambahkan sesi praktik agar mahasiswa dapat membuat janji."
                icon="calendar-range"
            >
                <x-slot:action>
                    <button type="button" class="btn btn--soft btn--md" data-dialog-open="tambah-jadwal">Tambah jadwal</button>
                </x-slot:action>
            </x-empty-state>
        @else
            @foreach ($jadwal as $iso => $items)
                <section class="day-group" aria-labelledby="jadwal-hari-{{ $iso }}">
                    <div class="day-group__head">
                        <h3 class="day-group__title" id="jadwal-hari-{{ $iso }}">{{ $items->first()->hari->label() }}</h3>
                        <span class="day-group__count">{{ $items->count() }} sesi</span>
                    </div>

                    <div class="manage">
                        <div class="manage__scroll">
                            <table class="table table--compact">
                                <thead>
                                    <tr>
                                        <th scope="col">Dokter</th>
                                        <th scope="col">Layanan</th>
                                        <th scope="col">Jam</th>
                                        <th scope="col">Ruang</th>
                                        <th scope="col">Kuota</th>
                                        <th scope="col">Status</th>
                                        <th scope="col" style="text-align: right;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($items as $j)
                                        <tr @class(['row--off' => ! $j->aktif])>
                                            <td class="table__cell-title">{{ $j->dokter->namaLengkap() }}</td>
                                            <td>{{ $j->layanan->nama }}</td>
                                            <td class="table__nowrap">{{ $j->jam_mulai }}–{{ $j->jam_selesai }}</td>
                                            <td>{{ $j->ruang }}</td>
                                            <td>{{ $j->kuota }} pasien</td>
                                            <td><x-status-badge :value="$j->aktif ? 'AKTIF' : 'NONAKTIF'" /></td>
                                            <td>
                                                <div class="table__actions">
                                                    <button type="button" class="btn btn--white btn--xs" data-dialog-open="ubah-jadwal-{{ $j->id }}">Ubah</button>
                                                    @if ($j->aktif)
                                                        <button type="button" class="btn btn--ghost btn--xs" style="color: var(--color-danger);" data-dialog-open="off-jadwal-{{ $j->id }}">Nonaktifkan</button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            @endforeach
        @endif
    </section>

    {{-- ================= DIALOG LAYANAN ================= --}}
    <x-dialog-form
        id="tambah-layanan"
        title="Tambah layanan"
        subtitle="Layanan baru langsung aktif dan dapat dipakai pada jadwal praktik."
        :action="route('petugas.layanan.store')"
        submit="Simpan layanan"
        hint="Kode antrean satu huruf kapital dan tidak boleh sama."
    >
        <div class="form-grid">
            <x-field name="nama" label="Nama layanan" :value="old('nama')" required placeholder="cth. Fisioterapi" />
            <x-field name="kode_antrean" label="Kode antrean" :value="old('kode_antrean')" required maxlength="1" placeholder="F" help="Satu huruf kapital." />
            <x-field name="urutan" label="Urutan tampil" type="number" :value="old('urutan', 1)" min="0" max="99" />
            <x-field name="ikon" label="Nama ikon" :value="old('ikon')" placeholder="cth. heart-pulse" help="Opsional, dipakai halaman publik." />
            <x-textarea-field name="deskripsi" label="Deskripsi" :value="old('deskripsi')" rows="3" placeholder="Ringkasan layanan yang diberikan." />
        </div>
    </x-dialog-form>

    {{-- ================= DIALOG JADWAL ================= --}}
    <x-dialog-form
        id="tambah-jadwal"
        title="Tambah jadwal praktik"
        subtitle="Sesi baru langsung aktif dan dapat dipilih mahasiswa."
        :action="route('petugas.jadwal.store')"
        submit="Simpan jadwal"
        hint="Jam selesai harus setelah jam mulai."
        wide
    >
        <div class="form-grid">
            <x-select-field
                name="dokter_id"
                label="Dokter"
                :value="old('dokter_id')"
                required
                :options="$dokter->mapWithKeys(fn ($d) => [$d->id => $d->namaLengkap()])->all()"
                placeholder="— Pilih dokter —"
            />
            <x-select-field
                name="layanan_id"
                label="Layanan"
                :value="old('layanan_id')"
                required
                :options="$layanan->pluck('nama', 'id')->all()"
                placeholder="— Pilih layanan —"
            />
            <x-select-field
                name="hari"
                label="Hari"
                :value="old('hari')"
                required
                :options="collect($hari)->mapWithKeys(fn ($h) => [$h->value => $h->label()])->all()"
                placeholder="— Pilih hari —"
            />
            <x-field name="ruang" label="Ruang" :value="old('ruang')" required placeholder="cth. Ruang 2" />
            <x-field name="jam_mulai" label="Jam mulai" type="time" :value="old('jam_mulai', \App\Support\Constants::JAM_MULAI)" required />
            <x-field name="jam_selesai" label="Jam selesai" type="time" :value="old('jam_selesai', \App\Support\Constants::JAM_SELESAI)" required />
            <x-field name="kuota" label="Kuota pasien" type="number" :value="old('kuota', 10)" required min="1" max="100" />
        </div>
    </x-dialog-form>

    @foreach ($layanan as $l)
        <x-dialog-form
            id="ubah-layanan-{{ $l->id }}"
            title="Ubah layanan"
            :subtitle="$l->nama . ' · kode ' . $l->kode_antrean"
            :action="route('petugas.layanan.update', $l)"
            method="PUT"
            submit="Simpan perubahan"
        >
            <div class="form-grid">
                <x-field name="nama" label="Nama layanan" :value="$l->nama" required />
                <x-field name="kode_antrean" label="Kode antrean" :value="$l->kode_antrean" required maxlength="1" />
                <x-field name="urutan" label="Urutan tampil" type="number" :value="$l->urutan" min="0" max="99" />
                <x-field name="ikon" label="Nama ikon" :value="$l->ikon" />
                <x-textarea-field name="deskripsi" label="Deskripsi" :value="$l->deskripsi" rows="3" />
            </div>
        </x-dialog-form>

        @if ($l->aktif)
            <x-confirm-dialog
                :id="'off-layanan-' . $l->id"
                title="Nonaktifkan layanan?"
                :message="$l->nama . ' tidak akan tampil saat pendaftaran maupun filter jadwal. Sesi jadwal yang memakai layanan ini perlu disesuaikan.'"
                :action="route('petugas.layanan.nonaktifkan', $l)"
                submit="Nonaktifkan layanan"
            />
        @endif
    @endforeach

    @foreach ($jadwal->flatten() as $j)
        <x-dialog-form
            id="ubah-jadwal-{{ $j->id }}"
            title="Ubah jadwal"
            :subtitle="$j->dokter->namaLengkap() . ' · ' . $j->hari->label()"
            :action="route('petugas.jadwal.update', $j)"
            method="PUT"
            submit="Simpan perubahan"
            wide
        >
            <div class="form-grid">
                <x-select-field
                    name="dokter_id"
                    label="Dokter"
                    :value="$j->dokter_id"
                    required
                    :options="$dokter->mapWithKeys(fn ($d) => [$d->id => $d->namaLengkap()])->all()"
                />
                <x-select-field
                    name="layanan_id"
                    label="Layanan"
                    :value="$j->layanan_id"
                    required
                    :options="$layanan->pluck('nama', 'id')->all()"
                />
                <x-select-field
                    name="hari"
                    label="Hari"
                    :value="$j->hari->value"
                    required
                    :options="collect($hari)->mapWithKeys(fn ($h) => [$h->value => $h->label()])->all()"
                    :placeholder="null"
                />
                <x-field name="ruang" label="Ruang" :value="$j->ruang" required />
                <x-field name="jam_mulai" label="Jam mulai" type="time" :value="$j->jam_mulai" required />
                <x-field name="jam_selesai" label="Jam selesai" type="time" :value="$j->jam_selesai" required />
                <x-field name="kuota" label="Kuota pasien" type="number" :value="$j->kuota" required min="1" max="100" />
            </div>
        </x-dialog-form>

        @if ($j->aktif)
            <x-confirm-dialog
                :id="'off-jadwal-' . $j->id"
                title="Nonaktifkan jadwal?"
                :message="$j->dokter->namaLengkap() . ' — ' . $j->hari->label() . ' ' . $j->jam_mulai . '–' . $j->jam_selesai . '. Sesi ini tidak lagi muncul saat mahasiswa membuat janji.'"
                :action="route('petugas.jadwal.nonaktifkan', $j)"
                submit="Nonaktifkan jadwal"
            />
        @endif
    @endforeach
@endsection
