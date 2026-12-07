@extends('layouts.auth')

@section('title', 'Masuk · Klinik UPN "Veteran" Jawa Timur')

@section('body')
<div class="auth">

    <aside class="auth__aside" aria-label="Tentang layanan">
        <x-brand variant="dark" :href="route('login')" />

        <div>
            <h1 class="auth__aside-title">Satu portal untuk seluruh layanan klinik kampus.</h1>
            <p class="auth__aside-text">
                Ajukan janji pemeriksaan, pantau nomor antrean, unduh riwayat medis, dan pinjam alat kesehatan
                tanpa harus mengantre di loket.
            </p>

            <ul class="auth__points" style="margin-top: var(--sp-24);">
                <li class="auth__point"><x-icon name="calendar-check" :size="16" /> Janji pemeriksaan terjadwal</li>
                <li class="auth__point"><x-icon name="radio" :size="16" /> Antrean real-time per poli</li>
                <li class="auth__point"><x-icon name="clipboard" :size="16" /> Rekam medis dan e-resep</li>
                <li class="auth__point"><x-icon name="box" :size="16" /> Peminjaman alat kesehatan</li>
            </ul>
        </div>

        <p class="auth__point">
            <x-icon name="shield-check" :size="16" />
            Terintegrasi SIAKAD UPN "Veteran" Jawa Timur
        </p>
    </aside>

    <main class="auth__main">
        <div class="auth__card">
            <div class="auth__main-logo">
                <x-brand :href="route('login')" />
            </div>

            <h2 class="auth__title">Masuk ke akun</h2>
            <p class="auth__text">Gunakan NIM (mahasiswa) atau NIP (petugas) beserta kata sandi Anda.</p>

            @if ($errors->any())
                <div class="auth__alert" role="alert" style="margin-top: var(--sp-16);">
                    <x-icon name="siren" :size="16" />
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="auth__form" novalidate>
                @csrf

                <x-field
                    name="nim_nip"
                    label="NIM / NIP"
                    :value="old('nim_nip')"
                    placeholder="cth. 25082010048"
                    required
                    autocomplete="username"
                    inputmode="numeric"
                    autofocus
                />

                <div class="field">
                    <label class="field__label" for="f-password">Kata sandi</label>
                    <div class="field__with-action">
                        <input
                            id="f-password"
                            name="password"
                            type="password"
                            class="field__input"
                            required
                            autocomplete="current-password"
                            @if ($errors->has('password')) aria-invalid="true" @endif
                        >
                        <button
                            type="button"
                            class="field__action"
                            data-password-toggle="f-password"
                            aria-controls="f-password"
                            aria-pressed="false"
                        >Tampilkan</button>
                    </div>
                    @error('password')
                        <span class="field__error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="auth__row">
                    <label class="auth__check">
                        <input type="checkbox" name="ingat" value="1" @checked(old('ingat'))>
                        Ingat saya
                    </label>
                    <a href="#" class="auth__link">Lupa kata sandi?</a>
                </div>

                <button type="submit" class="btn btn--primary btn--lg btn--block">
                    Masuk <x-icon name="arrow-right" :size="16" />
                </button>
            </form>

            <div class="auth__note">
                <p class="auth__note-title"><x-icon name="siren" :size="14" /> Akun demo</p>
                <p class="auth__note-text">
                    Mahasiswa <strong>25082010048</strong> &middot; Petugas <strong>198504122010011002</strong>,
                    kata sandi <strong>klinik123</strong>. Hapus blok ini sebelum versi produksi.
                </p>
            </div>

            <p class="auth__foot">
                Belum punya akses? Hubungi petugas klinik di Gedung Wahidin lantai 1.<br>
                &copy; 2026 Klinik UPN "Veteran" Jawa Timur
            </p>
        </div>
    </main>
</div>
@endsection
