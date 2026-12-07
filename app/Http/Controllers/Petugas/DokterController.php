<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Dokter;
use App\Models\Layanan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DokterController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $dokter = Dokter::with(['layanan', 'jadwal'])
            ->when($q !== '', fn ($c) => $c->where(fn ($w) => $w
                ->where('nama', 'like', "%{$q}%")
                ->orWhere('spesialisasi', 'like', "%{$q}%")))
            ->orderBy('nama')
            ->get();

        return view('pages.petugas.dokter', [
            'dokter' => $dokter,
            'layanan' => Layanan::orderBy('urutan')->get(),
            'q' => $q,
            'ringkasan' => [
                'total' => Dokter::count(),
                'aktif' => Dokter::where('aktif', true)->count(),
                'spesialisasi' => Dokter::where('aktif', true)->distinct()->count('spesialisasi'),
                'jadwal' => \App\Models\JadwalPraktik::where('aktif', true)->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        Dokter::create($this->validasi($request) + ['aktif' => true]);

        return back()->with('status', 'Dokter baru ditambahkan.');
    }

    public function update(Request $request, Dokter $dokter)
    {
        $dokter->update($this->validasi($request, $dokter));

        return back()->with('status', 'Data dokter diubah.');
    }

    public function nonaktifkan(Dokter $dokter)
    {
        $dokter->update(['aktif' => false]);

        return back()->with('status', 'Dokter dinonaktifkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?Dokter $dokter = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'min:2', 'max:150'],
            'gelar' => ['nullable', 'string', 'max:100'],
            'spesialisasi' => ['required', 'string', 'max:150'],
            'layanan_id' => ['nullable', 'string', 'exists:layanan,id'],
            'sip' => ['nullable', 'string', 'max:100'],
            'rating' => ['required', 'numeric', 'between:0,5'],
            'pengalaman_tahun' => ['required', 'integer', 'min:0', 'max:80'],
        ]);
    }
}
