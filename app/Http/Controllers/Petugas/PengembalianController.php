<?php

namespace App\Http\Controllers\Petugas;

use App\Enums\KondisiPengembalian;
use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Pengembalian;
use App\Services\PengembalianService;
use App\Support\Constants;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PengembalianController extends Controller
{
    public function __construct(private readonly PengembalianService $service) {}

    public function index()
    {
        $pending = Pengembalian::with(['peminjaman.alat', 'peminjaman.peminjam'])
            ->whereHas('peminjaman', fn ($q) => $q->where('status', StatusPeminjaman::PENGEMBALIAN_DIAJUKAN))
            ->orderBy('diajukan_pada')
            ->get();

        $riwayat = Pengembalian::with(['peminjaman.alat', 'peminjaman.peminjam', 'diverifikasiOleh'])
            ->whereHas('peminjaman', fn ($q) => $q->where('status', StatusPeminjaman::DIKEMBALIKAN))
            ->orderByDesc('diverifikasi_pada')
            ->limit(20)
            ->get();

        return view('pages.petugas.pengembalian', [
            'pending' => $pending,
            'riwayat' => $riwayat,
            'kondisi' => KondisiPengembalian::cases(),
            'tarif' => [
                ['label' => 'Terlambat per hari', 'nilai' => Constants::DENDA_PER_HARI],
                ['label' => 'Rusak ringan', 'nilai' => Constants::DENDA_RUSAK_RINGAN],
                ['label' => 'Rusak berat', 'nilai' => Constants::DENDA_RUSAK_BERAT],
                ['label' => 'Hilang', 'nilai' => Constants::DENDA_HILANG],
                ['label' => 'Tidak lengkap', 'nilai' => Constants::DENDA_TIDAK_LENGKAP],
            ],
        ]);
    }

    public function verifikasi(Request $request, Pengembalian $pengembalian)
    {
        $data = $request->validate([
            'kondisi' => ['required', Rule::enum(KondisiPengembalian::class)],
            'lengkap' => ['required', 'boolean'],
            'catatan_kerusakan' => ['nullable', 'string', 'max:1000'],
            'tanggal_kembali' => ['nullable', 'date'],
        ]);

        $this->service->verifikasi(
            $pengembalian,
            $request->user(),
            KondisiPengembalian::from($data['kondisi']),
            (bool) $data['lengkap'],
            $data['catatan_kerusakan'] ?? null,
            $data['tanggal_kembali'] ?? null,
        );

        return back()->with('status', 'Pengembalian diverifikasi.');
    }
}
