<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\KategoriAlat;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AlatController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $kategoriId = $request->query('kategori');

        $alat = Alat::with('kategori')
            ->when($q !== '', fn ($c) => $c->where(fn ($w) => $w
                ->where('nama', 'like', "%{$q}%")
                ->orWhere('kode', 'like', "%{$q}%")))
            ->when($kategoriId, fn ($c) => $c->where('kategori_id', $kategoriId))
            ->orderBy('kode')
            ->get();

        return view('pages.petugas.alat', [
            'alat' => $alat,
            'kategori' => KategoriAlat::orderBy('nama')->get(),
            'q' => $q,
            'kategoriId' => $kategoriId,
            'ringkasan' => [
                'jenis' => Alat::count(),
                'aktif' => Alat::where('aktif', true)->count(),
                'stok' => (int) Alat::where('aktif', true)->sum('stok'),
                'rendah' => Alat::where('aktif', true)->where('stok', '<=', 1)->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        Alat::create([
            ...$data,
            'stok' => $data['stok_total'],
            'aktif' => true,
        ]);

        return back()->with('status', 'Alat baru ditambahkan.');
    }

    public function update(Request $request, Alat $alat)
    {
        $data = $this->validasi($request, $alat);

        // Sesuaikan stok tersedia bila total stok berubah.
        $delta = $data['stok_total'] - $alat->stok_total;
        $data['stok'] = max(0, $alat->stok + $delta);

        $alat->update($data);

        return back()->with('status', 'Data alat diubah.');
    }

    public function nonaktifkan(Alat $alat)
    {
        $alat->update(['aktif' => false]);

        return back()->with('status', 'Alat dinonaktifkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?Alat $alat = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'regex:/^M-\d{2,3}$/', Rule::unique('alat', 'kode')->ignore($alat?->id)],
            'nama' => ['required', 'string', 'min:2', 'max:150'],
            'kategori_id' => ['required', 'string', 'exists:kategori_alat,id'],
            'deskripsi' => ['required', 'string', 'min:10', 'max:2000'],
            'stok_total' => ['required', 'integer', 'min:0', 'max:10000'],
            'maks_hari' => ['required', 'integer', 'min:1', 'max:30'],
        ], [
            'kode.regex' => 'Kode alat harus berformat M-00 (contoh M-13).',
        ]);
    }
}
