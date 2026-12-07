<?php

namespace Tests\Feature;

use App\Enums\KondisiPengembalian;
use App\Enums\StatusAntrean;
use App\Enums\StatusPeminjaman;
use App\Models\Alat;
use App\Models\Antrean;
use App\Models\JadwalPraktik;
use App\Models\Peminjaman;
use App\Models\RekamMedis;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class AlurUtamaTest extends TestCase
{
    use DatabaseTransactions;

    private function petugas(): User
    {
        return User::where('role', 'PETUGAS')->firstOrFail();
    }

    private function mahasiswaBaru(): User
    {
        return User::create([
            'nim_nip' => (string) random_int(10000000000, 99999999999),
            'nama' => 'Uji ' . Str::random(5),
            'email' => Str::lower(Str::random(8)) . '@upnjatim.ac.id',
            'role' => 'MAHASISWA',
            'prodi' => 'Informatika',
            'aktif' => true,
            'password' => 'klinik123',
        ]);
    }

    public function test_login_menggunakan_nim_nip_dan_password(): void
    {
        $mhs = User::where('role', 'MAHASISWA')->firstOrFail();

        // Password salah ditolak.
        $this->post(route('login'), ['nim_nip' => $mhs->nim_nip, 'password' => 'salah-sekali'])
            ->assertSessionHasErrors('nim_nip');
        $this->assertGuest();

        // Password benar masuk dan diarahkan ke beranda mahasiswa.
        $this->post(route('login'), ['nim_nip' => $mhs->nim_nip, 'password' => 'klinik123'])
            ->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($mhs);
    }

    public function test_login_petugas_tidak_terlempar_ke_halaman_mahasiswa(): void
    {
        $petugas = $this->petugas();

        // Pengunjung sempat membuka halaman mahasiswa -> Laravel menyimpan url.intended.
        $this->get('/beranda')->assertRedirect(route('login'));

        // Login petugas harus ke dashboard petugas, bukan /beranda (yang akan 403).
        $this->post(route('login'), ['nim_nip' => $petugas->nim_nip, 'password' => 'klinik123'])
            ->assertRedirect(route('petugas.dashboard'));
        $this->assertAuthenticatedAs($petugas);

        $this->get(route('petugas.dashboard'))->assertOk();
    }

    public function test_login_mahasiswa_tetap_menghormati_intended(): void
    {
        $mhs = User::where('role', 'MAHASISWA')->firstOrFail();

        // Halaman mahasiswa yang diminta sebelum login harus dihormati.
        $this->get('/riwayat-medis')->assertRedirect(route('login'));

        $this->post(route('login'), ['nim_nip' => $mhs->nim_nip, 'password' => 'klinik123'])
            ->assertRedirect(route('riwayat-medis'));
        $this->assertAuthenticatedAs($mhs);
    }

    public function test_semua_halaman_petugas_dapat_dibuka(): void
    {
        $petugas = $this->petugas();

        foreach (['petugas.dashboard', 'petugas.antrean', 'petugas.peminjaman', 'petugas.pengembalian', 'petugas.alat', 'petugas.dokter', 'petugas.jadwal'] as $nama) {
            $this->actingAs($petugas)->get(route($nama))->assertOk();
        }
    }

    public function test_halaman_figma_merender_komponen_desain(): void
    {
        $this->actingAs($this->mahasiswaBaru())
            ->get(route('beranda'))
            ->assertOk()
            ->assertSee('Buat Janji Pemeriksaan Online')
            ->assertSee('service-card', false)
            ->assertSee('footer__grid', false)
            ->assertSee('navbar__nav', false);

        $this->actingAs($this->petugas())
            ->get(route('petugas.antrean'))
            ->assertOk()
            ->assertSee('Antrean &amp; Panggilan', false)
            ->assertSee('stat-card', false)
            ->assertSee('sidebar__link', false)
            ->assertSee('topbar__title', false);
    }

    public function test_filter_antrean_poli_dan_status_bekerja(): void
    {
        $petugas = $this->petugas();
        $mhs = $this->mahasiswaBaru();
        $jadwal = JadwalPraktik::with('layanan')->where('aktif', true)->firstOrFail();

        $this->actingAs($mhs)->post(route('buat-janji.store'), [
            'jadwal_id' => $jadwal->id,
            'keluhan' => 'Kontrol rutin',
        ])->assertRedirect();

        $antrean = Antrean::where('mahasiswa_id', $mhs->id)->firstOrFail();
        $kode = strtolower($jadwal->layanan->kode_antrean);

        // Filter poli cocok -> nomor tampil.
        $this->actingAs($petugas)
            ->get(route('petugas.antrean', ['poli' => $kode, 'tanggal' => $antrean->tanggal->toDateString()]))
            ->assertOk()
            ->assertSee($antrean->nomor);

        // Filter status yang tidak cocok -> kosong.
        $this->actingAs($petugas)
            ->get(route('petugas.antrean', ['status' => 'selesai', 'tanggal' => $antrean->tanggal->toDateString()]))
            ->assertOk()
            ->assertSee('Tidak ada antrean');
    }

    public function test_alur_janji_panggil_rekam_medis_lalu_tampil_di_riwayat(): void
    {
        $mhs = $this->mahasiswaBaru();
        $jadwal = JadwalPraktik::with('layanan')->where('aktif', true)->orderByDesc('kuota')->firstOrFail();

        $this->actingAs($mhs)
            ->post(route('buat-janji.store'), ['jadwal_id' => $jadwal->id, 'keluhan' => 'Demam tiga hari'])
            ->assertRedirect();

        $antrean = Antrean::where('mahasiswa_id', $mhs->id)->latest('created_at')->firstOrFail();
        $this->assertSame(StatusAntrean::MENUNGGU, $antrean->status);
        $this->assertStringStartsWith($jadwal->layanan->kode_antrean . '-', $antrean->nomor);

        // Petugas memanggil lalu mencatat rekam medis.
        $this->actingAs($this->petugas())->post(route('petugas.antrean.panggil', $antrean))->assertRedirect();
        $this->assertSame(StatusAntrean::DIPANGGIL, $antrean->fresh()->status);

        $this->actingAs($this->petugas())
            ->post(route('petugas.antrean.rekam-medis', $antrean), [
                'diagnosis' => 'ISPA ringan',
                'berat_badan' => 60,
                'tinggi_badan' => 170,
                'resep' => [['nama_obat' => 'Paracetamol', 'jumlah' => '3x1', 'aturan_pakai' => 'Setelah makan']],
            ])
            ->assertRedirect();

        $this->assertSame(StatusAntrean::SELESAI, $antrean->fresh()->status);
        $rekam = RekamMedis::where('antrean_id', $antrean->id)->firstOrFail();
        $this->assertEqualsWithDelta(20.8, $rekam->imt, 0.1);
        $this->assertSame(1, $rekam->resepItem()->count());

        $this->actingAs($mhs)->get(route('riwayat-medis.show', $rekam))->assertOk()->assertSee('ISPA ringan');
    }

    public function test_alur_peminjaman_setujui_ambil_kembali_verifikasi(): void
    {
        $mhs = $this->mahasiswaBaru();
        $alat = Alat::where('aktif', true)->where('stok', '>', 1)->firstOrFail();
        $stokAwal = $alat->stok;

        $this->actingAs($mhs)->post(route('peminjaman.store'), [
            'alat_id' => $alat->id,
            'tgl_mulai' => today()->toDateString(),
            'tgl_kembali' => today()->addDay()->toDateString(),
            'jumlah' => 1,
            'keperluan' => 'Praktikum keperawatan',
        ])->assertRedirect();

        $peminjaman = Peminjaman::where('peminjam_id', $mhs->id)->firstOrFail();
        $this->assertSame(StatusPeminjaman::DIAJUKAN, $peminjaman->status);

        $this->actingAs($this->petugas())->post(route('petugas.peminjaman.setujui', $peminjaman))->assertRedirect();
        $this->assertSame(StatusPeminjaman::DISETUJUI, $peminjaman->fresh()->status);
        $this->assertSame($stokAwal - 1, $alat->fresh()->stok);

        $this->actingAs($this->petugas())->post(route('petugas.peminjaman.ambil', $peminjaman))->assertRedirect();
        $this->assertSame(StatusPeminjaman::DIPINJAM, $peminjaman->fresh()->status);

        $this->actingAs($mhs)->post(route('peminjaman.kembali', $peminjaman), ['catatan_mahasiswa' => 'Kondisi baik'])->assertRedirect();
        $peminjaman->refresh();
        $this->assertSame(StatusPeminjaman::PENGEMBALIAN_DIAJUKAN, $peminjaman->status);

        $this->actingAs($this->petugas())->post(route('petugas.pengembalian.verifikasi', $peminjaman->pengembalian), [
            'kondisi' => KondisiPengembalian::BAIK->value,
            'lengkap' => '1',
            'tanggal_kembali' => today()->toDateString(),
        ])->assertRedirect();

        $this->assertSame(StatusPeminjaman::DIKEMBALIKAN, $peminjaman->fresh()->status);
        $this->assertSame($stokAwal, $alat->fresh()->stok);
    }

    public function test_ubah_jadwal_tampil_di_halaman_mahasiswa(): void
    {
        $jadwal = JadwalPraktik::with('dokter')->where('aktif', true)->firstOrFail();

        $this->actingAs($this->petugas())->put(route('petugas.jadwal.update', $jadwal), [
            'dokter_id' => $jadwal->dokter_id,
            'layanan_id' => $jadwal->layanan_id,
            'hari' => $jadwal->hari->value,
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
            'ruang' => 'Ruang Uji',
            'kuota' => 7,
        ])->assertRedirect();

        $jadwal->refresh();
        $this->assertSame('10:00', $jadwal->jam_mulai);
        $this->assertSame('Ruang Uji', $jadwal->ruang);

        $this->actingAs($this->mahasiswaBaru())
            ->get(route('jadwal-dokter'))
            ->assertOk()
            ->assertSee($jadwal->dokter->nama);
    }
}
