@props(['user' => ['name' => 'Pelix', 'role' => 'Civitas UPN'], 'notifications' => 0])

@php
    // Label dari Figma; `route` diarahkan ke rute yang benar-benar ada.
    // Yang belum dikonversi diberi route null dan dirender non-aktif.
    $items = [
        ['label' => 'Beranda', 'route' => 'beranda'],
        ['label' => 'Buat Janji', 'route' => 'buat-janji'],
        ['label' => 'Live Antrian', 'route' => 'antrean.live'],
        ['label' => 'Jadwal Dokter', 'route' => 'jadwal-dokter'],
        ['label' => 'Riwayat Medis', 'route' => 'riwayat-medis'],
        ['label' => 'Peminjaman Alat', 'route' => 'peminjaman.formulir'],
    ];
@endphp

<header class="navbar">
    <div class="navbar__inner container">
        <x-brand :href="route('beranda')" />

        <div class="navbar__menu" id="navbar-menu">
            <div class="navbar__menu-inner">
                <nav class="navbar__nav" aria-label="Navigasi utama">
                    @foreach ($items as $item)
                        @php
                            $available = $item['route'] && Route::has($item['route']);
                            $active = $available && request()->routeIs($item['route']);
                            $href = $available ? route($item['route']) : '#';
                        @endphp
                        <a href="{{ $href }}" @class(['navbar__link', 'navbar__link--active' => $active]) @if ($active) aria-current="page" @endif>{{ $item['label'] }}</a>
                    @endforeach
                </nav>
            </div>
        </div>

        <div class="navbar__actions">
            <a href="{{ Route::has('notifikasi') ? route('notifikasi') : '#' }}" class="icon-button" aria-label="Notifikasi, {{ $notifications }} belum dibaca">
                <x-icon name="bell" :size="20" />
                @if ($notifications > 0)
                    <span class="icon-button__badge">{{ $notifications }}</span>
                @endif
            </a>
            <button type="button" class="navbar__profile" aria-label="Menu profil {{ $user['name'] }}">
                <span class="navbar__divider" aria-hidden="true"></span>
                <span class="navbar__avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user['name'], 0, 1)) }}</span>
                <span class="navbar__identity">
                    <span class="navbar__name">{{ $user['name'] }}</span>
                    <span class="navbar__role">{{ $user['role'] }}</span>
                </span>
                <x-icon name="chevron-down" class="navbar__chevron" :size="16" />
            </button>
        </div>

        <button type="button" class="navbar__toggle" data-toggle aria-controls="navbar-menu" aria-expanded="false" aria-label="Buka atau tutup menu navigasi">
            <span class="navbar__toggle-bar"></span>
            <span class="navbar__toggle-bar"></span>
            <span class="navbar__toggle-bar"></span>
        </button>
    </div>
</header>
