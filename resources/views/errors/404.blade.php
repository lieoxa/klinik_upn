@extends('layouts.auth')

@section('title', 'Halaman tidak ditemukan · Klinik UPN "Veteran" Jawa Timur')

@section('body')
<main class="error-page">
    <div class="error-page__inner">
        <p class="error-page__code">404</p>
        <h1 class="error-page__title">Halaman tidak ditemukan</h1>
        <p class="error-page__text">
            Alamat yang Anda buka tidak tersedia atau sudah dipindahkan. Periksa kembali tautannya,
            atau kembali ke portal layanan klinik.
        </p>

        <div class="error-page__actions">
            @auth
                <a href="{{ auth()->user()->isPetugas() ? route('petugas.dashboard') : route('beranda') }}" class="btn btn--primary btn--md">
                <x-icon name="layout-dashboard" :size="16" /> Kembali ke {{ auth()->user()->isPetugas() ? 'Dashboard' : 'Beranda' }}
                </a>
            @else
                <a href="{{ route('login') }}" class="btn btn--primary btn--md">
                    <x-icon name="log-out" :size="16" /> Masuk ke portal
                </a>
            @endauth
            <a href="mailto:klinik@upnjatim.ac.id" class="btn btn--white btn--md">
                <x-icon name="mail" :size="16" /> Laporkan tautan
            </a>
        </div>
    </div>
</main>
@endsection
