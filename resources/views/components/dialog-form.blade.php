@props([
    'id',
    'title',
    'subtitle' => null,
    'action',
    'method' => 'POST',
    'submit' => 'Simpan',
    'hint' => null,
    'open' => false,
    'wide' => false,
])

@php
    // Dialog dibuka kembali otomatis bila validasi server gagal: form mengirim
    // `_dialog` = id dialog, dan komponen membandingkannya dengan old input.
    $open = $open || old('_dialog') === $id;
@endphp

{{--
    Dialog form kelola (Tambah / Ubah).
    Struktur: header tetap, isi bisa di-scroll, footer aksi tetap terlihat.
    Tombol pemicu memakai [data-dialog-open="id"], penutup [data-dialog-close].
    `open` dipakai agar dialog terbuka kembali saat validasi server gagal
    (nilai `_dialog` dikirim bersama form dan dicocokkan oleh pemanggil).
--}}
<dialog id="{{ $id }}" @class(['dialog', 'dialog--form', 'dialog--wide' => $wide]) @if ($open) data-open-on-load @endif>
    <form method="POST" action="{{ $action }}">
        @csrf
        @if (strtoupper($method) !== 'POST')
            @method($method)
        @endif
        <input type="hidden" name="_dialog" value="{{ $id }}">

        <div class="dialog__header">
            <div>
                <h2 class="dialog__title">{{ $title }}</h2>
                @if ($subtitle)
                    <p class="dialog__subtitle">{{ $subtitle }}</p>
                @endif
            </div>
            <button type="button" class="dialog__close" data-dialog-close aria-label="Tutup dialog">&times;</button>
        </div>

        <div class="dialog__content">
            {{ $slot }}
        </div>

        <div class="dialog__footer">
            @if ($hint)
                <p class="dialog__footer-hint">{{ $hint }}</p>
            @endif
            <button type="button" class="btn btn--white btn--md" data-dialog-close>Batal</button>
            <button type="submit" class="btn btn--primary btn--md">{{ $submit }}</button>
        </div>
    </form>
</dialog>
