<?php

namespace App\Support;

/**
 * Nilai bisnis yang tidak tersimpan di DB.
 * ponytail: ambang denda & slot direkonstruksi (kode Next.js lama hilang);
 * sesuaikan angka bila dokumen resmi sudah ada.
 */
final class Constants
{
    // Jam layanan klinik.
    public const JAM_MULAI = '08:00';
    public const JAM_SELESAI = '15:30';
    public const ISTIRAHAT_MULAI = '12:00';
    public const ISTIRAHAT_SELESAI = '13:00';

    public const SLOT_MENIT = 30;

    /** Menit toleransi kehadiran setelah dipanggil sebelum antrean dibatalkan otomatis. */
    public const BATAS_KONFIRMASI_MENIT = 15;

    // Denda peminjaman alat (rupiah).
    public const DENDA_PER_HARI = 5000;
    public const DENDA_RUSAK_RINGAN = 25000;
    public const DENDA_RUSAK_BERAT = 100000;
    public const DENDA_HILANG = 250000;
    public const DENDA_TIDAK_LENGKAP = 25000;
}
