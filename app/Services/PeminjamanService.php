<?php

namespace App\Services;

use App\Enums\StatusPeminjaman;
use App\Enums\TipeNotifikasi;
use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeminjamanService
{
    public function __construct(private readonly NotifikasiService $notifikasi) {}

    public function ajukan(User $peminjam, Alat $alat, string $tglMulai, string $tglKembali, int $jumlah, string $keperluan): Peminjaman
    {
        $mulai = CarbonImmutable::parse($tglMulai)->startOfDay();
        $kembali = CarbonImmutable::parse($tglKembali)->startOfDay();

        if ($mulai->lt(CarbonImmutable::today())) {
            throw ValidationException::withMessages(['tgl_mulai' => 'Tanggal mulai tidak boleh sebelum hari ini.']);
        }
        if ($kembali->lt($mulai)) {
            throw ValidationException::withMessages(['tgl_kembali' => 'Tanggal kembali harus setelah tanggal mulai.']);
        }
        if ($mulai->diffInDays($kembali) > $alat->maks_hari) {
            throw ValidationException::withMessages([
                'tgl_kembali' => "Maksimal peminjaman {$alat->maks_hari} hari.",
            ]);
        }
        if ($jumlah < 1 || $jumlah > $alat->stok) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah melebihi stok yang tersedia.']);
        }

        return DB::transaction(function () use ($peminjam, $alat, $mulai, $kembali, $jumlah, $keperluan) {
            return Peminjaman::create([
                'peminjam_id' => $peminjam->id,
                'alat_id' => $alat->id,
                'tgl_mulai' => $mulai->toDateString(),
                'tgl_kembali' => $kembali->toDateString(),
                'jumlah' => $jumlah,
                'keperluan' => $keperluan,
                'status' => StatusPeminjaman::DIAJUKAN,
            ]);
        });
    }

    /**
     * Setujui pengajuan dan potong stok alat.
     */
    public function setujui(Peminjaman $peminjaman, User $petugas): Peminjaman
    {
        return DB::transaction(function () use ($peminjaman, $petugas) {
            $peminjaman = Peminjaman::whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();

            if ($peminjaman->status !== StatusPeminjaman::DIAJUKAN) {
                throw ValidationException::withMessages(['peminjaman' => 'Hanya pengajuan yang bisa disetujui.']);
            }

            $alat = Alat::whereKey($peminjaman->alat_id)->lockForUpdate()->firstOrFail();
            if ($alat->stok < $peminjaman->jumlah) {
                throw ValidationException::withMessages(['peminjaman' => 'Stok alat tidak mencukupi untuk disetujui.']);
            }

            $alat->decrement('stok', $peminjaman->jumlah);

            $peminjaman->update([
                'status' => StatusPeminjaman::DISETUJUI,
                'diverifikasi_oleh_id' => $petugas->id,
                'diverifikasi_pada' => now(),
            ]);

            $this->notifikasi->kirim(
                $peminjaman->peminjam,
                TipeNotifikasi::PEMINJAMAN_DISETUJUI,
                'Peminjaman disetujui',
                "Pengajuan peminjaman {$alat->nama} sebanyak {$peminjaman->jumlah} disetujui. Silakan ambil di klinik.",
                'PEMINJAMAN',
                $peminjaman->id,
                route('peminjaman.show', $peminjaman),
            );

            return $peminjaman;
        });
    }

    public function tolak(Peminjaman $peminjaman, User $petugas, string $alasan): Peminjaman
    {
        return DB::transaction(function () use ($peminjaman, $petugas, $alasan) {
            $peminjaman = Peminjaman::whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();

            if ($peminjaman->status !== StatusPeminjaman::DIAJUKAN) {
                throw ValidationException::withMessages(['peminjaman' => 'Hanya pengajuan yang bisa ditolak.']);
            }

            $peminjaman->update([
                'status' => StatusPeminjaman::DITOLAK,
                'alasan_penolakan' => $alasan,
                'diverifikasi_oleh_id' => $petugas->id,
                'diverifikasi_pada' => now(),
            ]);

            $this->notifikasi->kirim(
                $peminjaman->peminjam,
                TipeNotifikasi::PEMINJAMAN_DITOLAK,
                'Peminjaman ditolak',
                "Pengajuan peminjaman ditolak. Alasan: {$alasan}",
                'PEMINJAMAN',
                $peminjaman->id,
                route('peminjaman.show', $peminjaman),
            );

            return $peminjaman;
        });
    }

    /**
     * Serahkan alat ke peminjam (stok sudah dipotong saat persetujuan).
     */
    public function ambil(Peminjaman $peminjaman): Peminjaman
    {
        return DB::transaction(function () use ($peminjaman) {
            $peminjaman = Peminjaman::whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();

            if ($peminjaman->status !== StatusPeminjaman::DISETUJUI) {
                throw ValidationException::withMessages(['peminjaman' => 'Alat ini belum disetujui.']);
            }

            $peminjaman->update([
                'status' => StatusPeminjaman::DIPINJAM,
                'diambil_pada' => now(),
            ]);

            return $peminjaman;
        });
    }

    /**
     * Peminjam mengajukan pengembalian.
     */
    public function ajukanKembali(Peminjaman $peminjaman, ?string $catatan = null): Peminjaman
    {
        return DB::transaction(function () use ($peminjaman, $catatan) {
            $peminjaman = Peminjaman::whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();

            if ($peminjaman->status !== StatusPeminjaman::DIPINJAM) {
                throw ValidationException::withMessages(['peminjaman' => 'Hanya alat yang sedang dipinjam yang bisa dikembalikan.']);
            }

            $peminjaman->update(['status' => StatusPeminjaman::PENGEMBALIAN_DIAJUKAN]);

            $peminjaman->pengembalian()->create([
                'diajukan_pada' => now(),
                'catatan_mahasiswa' => $catatan,
            ]);

            return $peminjaman;
        });
    }
}
