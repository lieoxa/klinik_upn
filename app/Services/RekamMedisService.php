<?php

namespace App\Services;

use App\Enums\StatusAntrean;
use App\Models\Antrean;
use App\Models\RekamMedis;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RekamMedisService
{
    /**
     * Catat rekam medis dari sebuah antrean dan tandai antrean selesai.
     *
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $resep
     */
    public function catat(Antrean $antrean, User $petugas, array $data, array $resep = []): RekamMedis
    {
        return DB::transaction(function () use ($antrean, $petugas, $data, $resep) {
            $antrean = Antrean::whereKey($antrean->id)->lockForUpdate()->firstOrFail();

            if ($antrean->rekamMedis()->exists()) {
                throw ValidationException::withMessages(['antrean' => 'Rekam medis untuk antrean ini sudah ada.']);
            }

            $berat = isset($data['berat_badan']) ? (float) $data['berat_badan'] : null;
            $tinggi = isset($data['tinggi_badan']) ? (float) $data['tinggi_badan'] : null;

            $rekam = RekamMedis::create([
                'kode' => $this->kodeBerikutnya(),
                'antrean_id' => $antrean->id,
                'mahasiswa_id' => $antrean->mahasiswa_id,
                'dokter_id' => $antrean->dokter_id,
                'dicatat_oleh_id' => $petugas->id,
                'tekanan_darah' => $data['tekanan_darah'] ?? null,
                'suhu' => $data['suhu'] ?? null,
                'nadi' => $data['nadi'] ?? null,
                'berat_badan' => $berat,
                'tinggi_badan' => $tinggi,
                'imt' => $this->hitungImt($berat, $tinggi),
                'keluhan' => $data['keluhan'] ?? $antrean->keluhan,
                'anamnesis' => $data['anamnesis'] ?? '-',
                'pemeriksaan_fisik' => $data['pemeriksaan_fisik'] ?? null,
                'diagnosis' => $data['diagnosis'],
                'kode_icd' => $data['kode_icd'] ?? null,
                'tindakan' => $data['tindakan'] ?? null,
                'resep' => collect($resep)
                    ->map(fn ($r) => trim($r['nama_obat'] . ' ' . ($r['jumlah'] ?? '')))
                    ->filter()
                    ->implode('; ') ?: null,
                'catatan' => $data['catatan'] ?? null,
            ]);

            foreach (array_values($resep) as $i => $item) {
                $rekam->resepItem()->create([
                    'nama_obat' => $item['nama_obat'],
                    'dosis' => $item['dosis'] ?? null,
                    'jumlah' => $item['jumlah'] ?? '-',
                    'aturan_pakai' => $item['aturan_pakai'] ?? null,
                    'urutan' => $i,
                ]);
            }

            $antrean->update(['status' => StatusAntrean::SELESAI]);

            return $rekam;
        });
    }

    public function hitungImt(?float $berat, ?float $tinggi): ?float
    {
        if (! $berat || ! $tinggi) {
            return null;
        }

        $meter = $tinggi / 100;
        if ($meter <= 0) {
            return null;
        }

        return round($berat / ($meter * $meter), 1);
    }

    private function kodeBerikutnya(): string
    {
        $tahun = now()->year;
        $jumlah = RekamMedis::where('kode', 'like', "RM-{$tahun}-%")->count();

        return sprintf('RM-%d-%03d', $tahun, $jumlah + 1);
    }
}
