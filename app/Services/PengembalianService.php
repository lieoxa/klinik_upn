<?php

namespace App\Services;

use App\Enums\KondisiPengembalian;
use App\Enums\StatusPeminjaman;
use App\Enums\TipeNotifikasi;
use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use App\Support\Constants;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengembalianService
{
    public function __construct(private readonly NotifikasiService $notifikasi) {}

    public function verifikasi(
        Pengembalian $pengembalian,
        User $petugas,
        KondisiPengembalian $kondisi,
        bool $lengkap,
        ?string $catatanKerusakan,
        ?string $tanggalKembali = null,
    ): Pengembalian {
        return DB::transaction(function () use ($pengembalian, $petugas, $kondisi, $lengkap, $catatanKerusakan, $tanggalKembali) {
            $pengembalian = Pengembalian::whereKey($pengembalian->id)->lockForUpdate()->firstOrFail();
            $peminjaman = Peminjaman::whereKey($pengembalian->peminjaman_id)->lockForUpdate()->firstOrFail();

            if ($peminjaman->status !== StatusPeminjaman::PENGEMBALIAN_DIAJUKAN) {
                throw ValidationException::withMessages(['pengembalian' => 'Pengembalian ini sudah diverifikasi.']);
            }

            $tanggal = CarbonImmutable::parse($tanggalKembali ?? CarbonImmutable::today()->toDateString())->startOfDay();
            $denda = $this->hitungDenda($peminjaman, $kondisi, $lengkap, $tanggal);

            // Stok dikembalikan kecuali alat hilang.
            if ($kondisi !== KondisiPengembalian::HILANG) {
                Alat::whereKey($peminjaman->alat_id)->lockForUpdate()->firstOrFail()
                    ->increment('stok', $peminjaman->jumlah);
            }

            $pengembalian->update([
                'kondisi' => $kondisi,
                'lengkap' => $lengkap,
                'catatan_kerusakan' => $catatanKerusakan,
                'nominal_denda' => $denda,
                'tanggal_kembali' => $tanggal->toDateString(),
                'diverifikasi_oleh_id' => $petugas->id,
                'diverifikasi_pada' => now(),
            ]);

            $peminjaman->update(['status' => StatusPeminjaman::DIKEMBALIKAN]);

            $this->notifikasi->kirim(
                $peminjaman->peminjam,
                TipeNotifikasi::PENGEMBALIAN_SELESAI,
                'Pengembalian selesai',
                $denda > 0
                    ? 'Pengembalian diverifikasi. Denda: Rp' . number_format($denda, 0, ',', '.') . '.'
                    : 'Pengembalian diverifikasi tanpa denda. Terima kasih.',
                'PEMINJAMAN',
                $peminjaman->id,
                route('peminjaman.show', $peminjaman),
            );

            return $pengembalian;
        });
    }

    /**
     * ponytail: formula denda direkonstruksi; tarif di App\Support\Constants.
     */
    public function hitungDenda(Peminjaman $peminjaman, KondisiPengembalian $kondisi, bool $lengkap, CarbonImmutable $tanggalKembali): int
    {
        $denda = 0;

        $rencana = CarbonImmutable::parse($peminjaman->tgl_kembali)->startOfDay();
        if ($tanggalKembali->gt($rencana)) {
            $denda += (int) $tanggalKembali->diffInDays($rencana) * Constants::DENDA_PER_HARI;
        }

        $denda += match ($kondisi) {
            KondisiPengembalian::BAIK => 0,
            KondisiPengembalian::RUSAK_RINGAN => Constants::DENDA_RUSAK_RINGAN,
            KondisiPengembalian::RUSAK_BERAT => Constants::DENDA_RUSAK_BERAT,
            KondisiPengembalian::HILANG => Constants::DENDA_HILANG,
        };

        if (! $lengkap) {
            $denda += Constants::DENDA_TIDAK_LENGKAP;
        }

        return $denda;
    }
}
