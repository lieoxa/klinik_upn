@props(['value', 'label' => null])

@php
    // Kelas .state--* sudah ada di app.css; nilainya mengikuti token warna.
    $map = [
        // Antrean
        'MENUNGGU' => 'state--menunggu',
        'DIPANGGIL' => 'state--dipanggil',
        'DILEWATI' => 'state--dilewati',
        'SELESAI' => 'state--selesai',
        'DIBATALKAN' => 'state--dibatalkan',
        // Peminjaman
        'DIAJUKAN' => 'state--menunggu',
        'DISETUJUI' => 'state--dipanggil',
        'DITOLAK' => 'state--dibatalkan',
        'DIPINJAM' => 'state--dipanggil',
        'PENGEMBALIAN_DIAJUKAN' => 'state--menunggu',
        'DIKEMBALIKAN' => 'state--selesai',
        // Kondisi alat
        'BAIK' => 'state--selesai',
        'RUSAK_RINGAN' => 'state--menunggu',
        'RUSAK_BERAT' => 'state--menunggu',
        'HILANG' => 'state--dibatalkan',
        // Status data
        'AKTIF' => 'state--selesai',
        'NONAKTIF' => 'state--dibatalkan',
    ];

    if ($value instanceof \BackedEnum) {
        $token = $value->value;
        $text = $label ?? (method_exists($value, 'label') ? $value->label() : $value->name);
    } else {
        $token = (string) $value;
        $text = $label ?? $token;
    }
@endphp

<span {{ $attributes->merge(['class' => 'state ' . ($map[$token] ?? 'state--menunggu')]) }}>
    {{ $text }}
</span>
