<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\Hari;
use App\Http\Controllers\Controller;
use App\Models\Dokter;
use App\Models\JadwalPraktik;
use App\Models\Layanan;
use App\Support\Constants;
use Illuminate\Http\Request;

class JadwalDokterController extends Controller
{
    public function index(Request $request)
    {
        $layananId = $request->query('layanan');
        $hariIni = Hari::dariCarbon(today());

        $layanan = Layanan::where('aktif', true)->orderBy('urutan')->get();

        $dokter = Dokter::with(['layanan', 'jadwal' => fn ($q) => $q->where('aktif', true)->orderBy('jam_mulai')])
            ->where('aktif', true)
            ->when($layananId, fn ($q) => $q->where('layanan_id', $layananId))
            ->orderBy('nama')
            ->get();

        $jadwal = JadwalPraktik::with(['dokter', 'layanan'])
            ->where('aktif', true)
            ->when($layananId, fn ($q) => $q->where('layanan_id', $layananId))
            ->get()
            ->groupBy(fn ($j) => $j->hari->iso())
            ->sortKeys();

        return view('pages.mahasiswa.jadwal-dokter', [
            'layanan' => $layanan,
            'dokter' => $dokter,
            'jadwal' => $jadwal,
            'layananId' => $layananId,
            'hari' => Hari::cases(),
            'hariIni' => $hariIni,
            'jamLayanan' => Constants::JAM_MULAI . '–' . Constants::JAM_SELESAI . ' WIB',
            'totalJadwal' => $jadwal->flatten()->count(),
        ]);
    }
}
