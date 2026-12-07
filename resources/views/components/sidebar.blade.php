@props(['user' => null])

@php
    $petugas = $user ?? auth()->user();

    $fallback = ['name' => 'Apt. Larasati, S.Farm', 'role' => 'Farmasi Klinik', 'initials' => 'LF'];

    $profile = $petugas
        ? [
            'name' => $petugas->nama,
            'role' => $petugas->unit ?: 'Petugas Klinik',
            'initials' => \Illuminate\Support\Str::upper(
                \Illuminate\Support\Str::substr(
                    collect(explode(' ', \Illuminate\Support\Str::of($petugas->nama)->replace(['dr.', 'Ns.', 'Apt.', ','], '')->squish()->value()))
                        ->filter()->take(2)->map(fn ($k) => \Illuminate\Support\Str::substr($k, 0, 1))->implode(''), 0, 2
                )
            ) ?: 'PK',
        ]
        : $fallback;

    $items = [
        ['label' => 'Dashboard', 'route' => 'petugas.dashboard', 'icon' => 'layout-dashboard'],
        ['label' => 'Antrean & Panggilan', 'route' => 'petugas.antrean', 'icon' => 'list-ordered'],
        ['label' => 'Verifikasi Peminjaman', 'route' => 'petugas.peminjaman', 'icon' => 'clipboard-check'],
        ['label' => 'Verifikasi Pengembalian', 'route' => 'petugas.pengembalian', 'icon' => 'package-check'],
        ['label' => 'Data Alat & Stok', 'route' => 'petugas.alat', 'icon' => 'boxes'],
        ['label' => 'Data Dokter', 'route' => 'petugas.dokter', 'icon' => 'stethoscope'],
        ['label' => 'Jadwal & Layanan', 'route' => 'petugas.jadwal', 'icon' => 'calendar-range'],
    ];
@endphp

<aside class="sidebar" id="sidebar" aria-label="Menu ruang kerja petugas">
    <div class="sidebar__head">
        <x-brand variant="dark" :href="Route::has('petugas.dashboard') ? route('petugas.dashboard') : '#'" />
        <button type="button" class="sidebar__close" data-dismiss aria-label="Tutup menu">
            <span class="sidebar__close-bar"></span>
            <span class="sidebar__close-bar"></span>
        </button>
    </div>

    <nav class="sidebar__nav" aria-label="Navigasi petugas">
        <p class="sidebar__label">Ruang Kerja</p>
        <ul class="sidebar__list">
            @foreach ($items as $item)
                @php
                    $available = Route::has($item['route']);
                    $active = $available && request()->routeIs($item['route']);
                    $href = $available ? route($item['route']) : '#';
                @endphp
                <li>
                    <a href="{{ $href }}" @class(['sidebar__link', 'sidebar__link--active' => $active]) @if ($active) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" :size="18" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="sidebar__user">
        <div class="sidebar__user-row">
            <span class="sidebar__avatar">{{ $profile['initials'] }}</span>
            <div>
                <p class="sidebar__name">{{ $profile['name'] }}</p>
                <p class="sidebar__role">{{ $profile['role'] }}</p>
            </div>
        </div>
        <form method="POST" action="{{ Route::has('logout') ? route('logout') : '#' }}">
            @csrf
            <button type="submit" class="sidebar__logout"><x-icon name="log-out" :size="14" /> Keluar</button>
        </form>
    </div>
</aside>
