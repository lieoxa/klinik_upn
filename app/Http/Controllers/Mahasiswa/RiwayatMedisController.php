<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\RekamMedis;
use Illuminate\Http\Request;

class RiwayatMedisController extends Controller
{
    public function index(Request $request)
    {
        $rekam = RekamMedis::with(['dokter', 'resepItem', 'antrean.layanan'])
            ->where('mahasiswa_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        return view('pages.mahasiswa.riwayat-medis', [
            'rekam' => $rekam,
            'totalResep' => $rekam->sum(fn (RekamMedis $r) => $r->resepItem->count()),
            'terakhir' => $rekam->first(),
        ]);
    }

    public function show(Request $request, RekamMedis $rekamMedis)
    {
        abort_unless($rekamMedis->mahasiswa_id === $request->user()->id, 403);

        $rekamMedis->load(['dokter.layanan', 'dicatatOleh', 'resepItem', 'antrean.layanan']);

        return view('pages.mahasiswa.riwayat-medis-detail', ['rekam' => $rekamMedis]);
    }
}
