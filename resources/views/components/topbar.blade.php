@props([
    'date' => null,
    'user' => null,
    'notifications' => null,
])

@php
    $petugas = $user ?? auth()->user();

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
        : ['name' => 'Apt. Larasati, S.Farm', 'role' => 'Petugas Klinik', 'initials' => 'LF'];

    $date ??= now()->locale('id')->translatedFormat('l, j F Y');

    // Badge notifikasi: pakai nilai eksplisit bila dikirim, selain itu hitung
    // sendiri dari tabel notifikasi milik petugas yang sedang login.
    $notifications ??= $petugas
        ? \App\Models\Notifikasi::where('user_id', $petugas->id)->where('dibaca', false)->count()
        : 0;
@endphp

<header class="topbar">
    <button type="button" class="topbar__toggle" data-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Buka atau tutup menu petugas">
        <span class="topbar__toggle-bar"></span>
        <span class="topbar__toggle-bar"></span>
        <span class="topbar__toggle-bar"></span>
    </button>

    <div class="topbar__heading">
        <p class="topbar__title">Ruang Kerja Petugas</p>
        <p class="topbar__date">{{ $date }}</p>
    </div>

    <a href="#" class="icon-button" aria-label="Notifikasi, {{ $notifications }} belum dibaca">
        <x-icon name="bell" :size="20" />
        @if ($notifications > 0)
            <span class="icon-button__badge">{{ $notifications }}</span>
        @endif
    </a>

    <div class="topbar__user">
        <span class="topbar__divider" aria-hidden="true"></span>
        <span class="topbar__avatar">{{ $profile['initials'] }}</span>
        <div class="topbar__identity">
            <p class="topbar__name">{{ $profile['name'] }}</p>
            <p class="topbar__role">{{ $profile['role'] }}</p>
        </div>
    </div>
</header>
