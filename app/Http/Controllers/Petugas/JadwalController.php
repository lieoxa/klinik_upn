<?php

namespace App\Http\Controllers\Petugas;

use App\Enums\Hari;
use App\Http\Controllers\Controller;
use App\Models\Dokter;
use App\Models\JadwalPraktik;
use App\Models\Layanan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JadwalController extends Controller
{
    public function index()
    {
        $jadwal = JadwalPraktik::with(['dokter', 'layanan'])
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get()
            ->groupBy(fn ($j) => $j->hari->iso());

        return view('pages.petugas.jadwal', [
            'jadwal' => $jadwal,
            'layanan' => Layanan::orderBy('urutan')->get(),
            'dokter' => Dokter::orderBy('nama')->get(),
            'hari' => Hari::cases(),
            'ringkasan' => [
                'jadwal' => JadwalPraktik::count(),
                'jadwal_aktif' => JadwalPraktik::where('aktif', true)->count(),
                'layanan' => Layanan::count(),
                'kuota' => (int) JadwalPraktik::where('aktif', true)->sum('kuota'),
            ],
        ]);
    }

    // --- Jadwal praktik ---

    public function store(Request $request)
    {
        JadwalPraktik::create($this->validasiJadwal($request) + ['aktif' => true]);

        return back()->with('status', 'Jadwal baru ditambahkan.');
    }

    public function update(Request $request, JadwalPraktik $jadwal)
    {
        $jadwal->update($this->validasiJadwal($request));

        return back()->with('status', 'Jadwal diubah.');
    }

    public function nonaktifkan(JadwalPraktik $jadwal)
    {
        $jadwal->update(['aktif' => false]);

        return back()->with('status', 'Jadwal dinonaktifkan.');
    }

    // --- Layanan ---

    public function storeLayanan(Request $request)
    {
        Layanan::create($this->validasiLayanan($request) + ['aktif' => true]);

        return back()->with('status', 'Layanan baru ditambahkan.');
    }

    public function updateLayanan(Request $request, Layanan $layanan)
    {
        $layanan->update($this->validasiLayanan($request, $layanan));

        return back()->with('status', 'Layanan diubah.');
    }

    public function nonaktifkanLayanan(Layanan $layanan)
    {
        $layanan->update(['aktif' => false]);

        return back()->with('status', 'Layanan dinonaktifkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiJadwal(Request $request): array
    {
        return $request->validate([
            'dokter_id' => ['required', 'string', 'exists:dokter,id'],
            'layanan_id' => ['required', 'string', 'exists:layanan,id'],
            'hari' => ['required', Rule::enum(Hari::class)],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'ruang' => ['required', 'string', 'max:100'],
            'kuota' => ['required', 'integer', 'min:1', 'max:100'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiLayanan(Request $request, ?Layanan $layanan = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'min:2', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'kode_antrean' => ['required', 'string', 'regex:/^[A-Z]$/', Rule::unique('layanan', 'kode_antrean')->ignore($layanan?->id)],
            'ikon' => ['nullable', 'string', 'max:50'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:99'],
        ], [
            'kode_antrean.regex' => 'Kode antrean harus satu huruf kapital (contoh F atau A).',
        ]);
    }
}
