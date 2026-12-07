<?php

namespace App\Http\Controllers\Petugas;

use App\Enums\StatusAntrean;
use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Antrean;
use App\Models\Dokter;
use App\Models\Peminjaman;

class DashboardController extends Controller
{
    public function index()
    {
        $hariIni = today();

        $stat = [
            'antrean_hari_ini' => Antrean::whereDate('tanggal', $hariIni)->count(),
            'antrean_aktif' => Antrean::whereDate('tanggal', $hariIni)->aktif()->count(),
            'peminjaman_pengajuan' => Peminjaman::where('status', StatusPeminjaman::DIAJUKAN)->count(),
            'pengembalian_pending' => Peminjaman::where('status', StatusPeminjaman::PENGEMBALIAN_DIAJUKAN)->count(),
            'dokter_aktif' => Dokter::where('aktif', true)->count(),
            'alat_aktif' => Alat::where('aktif', true)->count(),
            'stok_rendah' => Alat::where('aktif', true)->where('stok', '<=', 1)->count(),
        ];

        $antreanHariIni = Antrean::with(['layanan', 'dokter', 'mahasiswa'])
            ->whereDate('tanggal', $hariIni)
            ->aktif()
            ->orderBy('urutan')
            ->limit(8)
            ->get();

        $antreanMenunggu = Antrean::whereDate('tanggal', $hariIni)
            ->where('status', StatusAntrean::MENUNGGU)->count();

        $peminjamanTerbaru = Peminjaman::with(['alat', 'peminjam'])
            ->whereIn('status', [StatusPeminjaman::DIAJUKAN, StatusPeminjaman::DISETUJUI])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('pages.petugas.dashboard', [
            'stat' => $stat,
            'antreanHariIni' => $antreanHariIni,
            'antreanMenunggu' => $antreanMenunggu,
            'peminjamanTerbaru' => $peminjamanTerbaru,
            'today' => today()->locale('id')->translatedFormat('l, j F Y'),
            'shift' => 'P-02',
        ]);
    }
}
