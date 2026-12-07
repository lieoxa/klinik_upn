<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Antrean;
use App\Models\JadwalPraktik;
use App\Services\AntreanService;
use Illuminate\Http\Request;

class BuatJanjiController extends Controller
{
    public function __construct(private readonly AntreanService $antrean) {}

    public function create(Request $request)
    {
        $jadwal = JadwalPraktik::with(['dokter', 'layanan'])
            ->where('aktif', true)
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();

        $pilih = $request->query('jadwal');

        return view('pages.mahasiswa.buat-janji', compact('jadwal', 'pilih'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'jadwal_id' => ['required', 'string', 'exists:jadwal_praktik,id'],
            'keluhan' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $jadwal = JadwalPraktik::with('layanan')->findOrFail($data['jadwal_id']);

        $antrean = $this->antrean->buat($request->user(), $jadwal, $data['keluhan']);

        return redirect()->route('buat-janji.berhasil', $antrean);
    }

    public function berhasil(Request $request, Antrean $antrean)
    {
        abort_unless($antrean->mahasiswa_id === $request->user()->id, 403);

        $antrean->load(['layanan', 'dokter', 'jadwal', 'mahasiswa']);

        return view('pages.mahasiswa.buat-janji-berhasil', compact('antrean'));
    }
}
