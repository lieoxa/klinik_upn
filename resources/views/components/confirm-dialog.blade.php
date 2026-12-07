@props([
    'id',
    'title',
    'message',
    'action',
    'submit' => 'Ya, lanjutkan',
    'tone' => 'danger',
    'trigger' => null,
])

{{--
    Dialog konfirmasi untuk aksi yang mengubah status (mis. Nonaktifkan dokter).
    Tombol pemicu memakai [data-dialog-open="id"].
--}}
<dialog id="{{ $id }}" class="dialog dialog--confirm">
    <form method="POST" action="{{ $action }}">
        @csrf

        <div class="dialog__header">
            <div>
                <h2 class="dialog__title">{{ $title }}</h2>
                <p class="dialog__subtitle">Tindakan ini dapat diubah kembali kapan saja.</p>
            </div>
            <button type="button" class="dialog__close" data-dialog-close aria-label="Tutup dialog">&times;</button>
        </div>

        <div class="dialog__content">
            <p>{{ $message }}</p>
        </div>

        <div class="dialog__footer">
            <button type="button" class="btn btn--white btn--md" data-dialog-close>Batal</button>
            <button type="submit" @class(['btn', 'btn--danger' => $tone === 'danger', 'btn--primary' => $tone === 'primary', 'btn--md'])>
                {{ $submit }}
            </button>
        </div>
    </form>
</dialog>
