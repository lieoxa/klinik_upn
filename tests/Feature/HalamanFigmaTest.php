<?php

namespace Tests\Feature;

use App\Enums\StatusAntrean;
use App\Enums\StatusPeminjaman;
use App\Models\Alat;
use App\Models\Antrean;
use App\Models\JadwalPraktik;
use App\Models\Notifikasi;
use App\Models\Peminjaman;
use App\Models\RekamMedis;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Halaman yang dibangun ulang dari Figma: live antrian, jadwal dokter,
 * riwayat medis, notifikasi, peminjaman mahasiswa, dan halaman kelola petugas.
 */
class HalamanFigmaTest extends TestCase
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

    public function test_semua_halaman_mahasiswa_dapat_dibuka(): void
    {
        $mhs = $this->mahasiswaBaru();

        foreach (['beranda', 'buat-janji', 'antrean.live', 'jadwal-dokter', 'riwayat-medis', 'notifikasi', 'peminjaman.formulir', 'peminjaman.saya'] as $nama) {
            $this->actingAs($mhs)->get(route($nama))->assertOk();
        }
    }

    public function test_live_antrian_menampilkan_antrean_sendiri_dan_filter_poli(): void
    {
        $mhs = $this->mahasiswaBaru();
        $jadwal = JadwalPraktik::with('layanan')->where('aktif', true)->firstOrFail();

        // Live antrian hanya menampilkan hari ini, jadi tanggal dibuat eksplisit.
        $antrean = app(\App\Services\AntreanService::class)
            ->buat($mhs, $jadwal, 'Kontrol tekanan darah', \Carbon\CarbonImmutable::today());

        $this->actingAs($mhs)
            ->get(route('antrean.live'))
            ->assertOk()
            ->assertSee('Live antrian')
            ->assertSee($antrean->nomor)
            ->assertSee('board__number', false);

        // Filter poli memakai kode antrean layanan.
        $this->actingAs($mhs)
            ->get(route('antrean.live', ['poli' => strtolower($jadwal->layanan->kode_antrean)]))
            ->assertOk()
            ->assertSee($antrean->nomor);
    }

    public function test_live_antrian_menampilkan_kondisi_kosong(): void
    {
        $this->actingAs($this->mahasiswaBaru())
            ->get(route('antrean.live'))
            ->assertOk()
            ->assertSee('Belum ada antrean');
    }

    public function test_jadwal_dokter_menampilkan_sesi_dan_filter_hari(): void
    {
        $mhs = $this->mahasiswaBaru();
        $jadwal = JadwalPraktik::with(['dokter', 'layanan'])->where('aktif', true)->firstOrFail();

        $this->actingAs($mhs)
            ->get(route('jadwal-dokter'))
            ->assertOk()
            ->assertSee($jadwal->dokter->nama)
            ->assertSee('schedule-card', false)
            ->assertSee('day-nav__item', false);

        // Filter hari yang sama tetap menampilkan sesi tersebut.
        $this->actingAs($mhs)
            ->get(route('jadwal-dokter', ['hari' => $jadwal->hari->value]))
            ->assertOk()
            ->assertSee($jadwal->dokter->nama);

        // Filter poli lain (jika ada) tidak menampilkan sesi ini.
        $lain = \App\Models\Layanan::where('aktif', true)->where('id', '!=', $jadwal->layanan_id)->first();
        if ($lain) {
            $this->actingAs($mhs)
                ->get(route('jadwal-dokter', ['layanan' => $lain->id]))
                ->assertOk()
                ->assertDontSee($jadwal->dokter->nama);
        }
    }

    public function test_riwayat_medis_menampilkan_kartu_kunjungan_dan_detail_resep(): void
    {
        $mhs = $this->mahasiswaBaru();
        $jadwal = JadwalPraktik::with('layanan')->where('aktif', true)->orderByDesc('kuota')->firstOrFail();

        $this->actingAs($mhs)
            ->post(route('buat-janji.store'), ['jadwal_id' => $jadwal->id, 'keluhan' => 'Batuk berdahak'])
            ->assertRedirect();

        $antrean = Antrean::where('mahasiswa_id', $mhs->id)->latest('created_at')->firstOrFail();

        $this->actingAs($this->petugas())->post(route('petugas.antrean.panggil', $antrean))->assertRedirect();
        $this->actingAs($this->petugas())
            ->post(route('petugas.antrean.rekam-medis', $antrean), [
                'diagnosis' => 'Bronkitis akut',
                'kode_icd' => 'J20.9',
                'berat_badan' => 58,
                'tinggi_badan' => 165,
                'resep' => [['nama_obat' => 'Ambroxol', 'jumlah' => '3x1', 'aturan_pakai' => 'Sesudah makan']],
            ])
            ->assertRedirect();

        $rekam = RekamMedis::where('antrean_id', $antrean->id)->firstOrFail();

        $this->actingAs($mhs)
            ->get(route('riwayat-medis'))
            ->assertOk()
            ->assertSee('Bronkitis akut')
            ->assertSee('visit__date', false)
            ->assertSee($rekam->kode);

        $this->actingAs($mhs)
            ->get(route('riwayat-medis.show', $rekam))
            ->assertOk()
            ->assertSee('Ambroxol')
            ->assertSee('J20.9')
            ->assertSee('resep-item', false);
    }

    public function test_riwayat_medis_milik_orang_lain_ditolak(): void
    {
        $mhs = $this->mahasiswaBaru();
        $rekam = RekamMedis::firstOrFail();

        $this->actingAs($mhs)->get(route('riwayat-medis.show', $rekam))->assertForbidden();
    }

    public function test_notifikasi_dapat_ditandai_terbaca(): void
    {
        $mhs = $this->mahasiswaBaru();

        $notif = Notifikasi::create([
            'id' => (string) Str::ulid(),
            'user_id' => $mhs->id,
            'tipe' => 'SISTEM',
            'judul' => 'Uji notifikasi',
            'isi' => 'Pesan uji untuk halaman notifikasi.',
            'dibaca' => false,
        ]);

        $this->actingAs($mhs)
            ->get(route('notifikasi'))
            ->assertOk()
            ->assertSee('Uji notifikasi')
            ->assertSee('notif--unread', false);

        $this->actingAs($mhs)->post(route('notifikasi.baca', $notif))->assertRedirect();
        $this->assertTrue($notif->fresh()->dibaca);

        $this->actingAs($mhs)->post(route('notifikasi.baca-semua'))->assertRedirect();
        $this->assertSame(0, Notifikasi::where('user_id', $mhs->id)->where('dibaca', false)->count());
    }

    public function test_halaman_peminjaman_mahasiswa_menampilkan_alat_dan_status(): void
    {
        $mhs = $this->mahasiswaBaru();
        $alat = Alat::where('aktif', true)->where('stok', '>', 0)->firstOrFail();

        $this->actingAs($mhs)
            ->get(route('peminjaman.formulir'))
            ->assertOk()
            ->assertSee($alat->nama)
            ->assertSee('choice', false)
            ->assertSee('price-table', false);

        $this->actingAs($mhs)->post(route('peminjaman.store'), [
            'alat_id' => $alat->id,
            'tgl_mulai' => today()->toDateString(),
            'tgl_kembali' => today()->addDay()->toDateString(),
            'jumlah' => 1,
            'keperluan' => 'Praktikum laboratorium',
        ])->assertRedirect();

        $peminjaman = Peminjaman::where('peminjam_id', $mhs->id)->firstOrFail();

        $this->actingAs($mhs)
            ->get(route('peminjaman.saya'))
            ->assertOk()
            ->assertSee($alat->nama)
            ->assertSee(StatusPeminjaman::DIAJUKAN->label());

        $this->actingAs($mhs)
            ->get(route('peminjaman.show', $peminjaman))
            ->assertOk()
            ->assertSee('timeline', false)
            ->assertSee('Pengajuan dikirim');
    }

    public function test_peminjaman_milik_orang_lain_ditolak(): void
    {
        $peminjaman = Peminjaman::firstOrFail();

        $this->actingAs($this->mahasiswaBaru())
            ->get(route('peminjaman.show', $peminjaman))
            ->assertForbidden();
    }

    public function test_ringkasan_peminjaman_saya_menghitung_status_enum(): void
    {
        $mhs = $this->mahasiswaBaru();
        $alat = Alat::where('aktif', true)->where('stok', '>', 0)->firstOrFail();

        $this->actingAs($mhs)->post(route('peminjaman.store'), [
            'alat_id' => $alat->id,
            'tgl_mulai' => today()->toDateString(),
            'tgl_kembali' => today()->addDay()->toDateString(),
            'jumlah' => 1,
            'keperluan' => 'Praktikum laboratorium',
        ])->assertRedirect();

        $peminjaman = Peminjaman::where('peminjam_id', $mhs->id)->firstOrFail();

        // Status di-cast ke enum: hitungan tidak boleh nol.
        $this->actingAs($mhs)
            ->get(route('peminjaman.saya'))
            ->assertOk()
            ->assertSeeInOrder(['Menunggu proses', '1'])
            ->assertSeeInOrder(['Selesai dikembalikan', '0']);
    }

    public function test_halaman_kelola_petugas_memakai_dialog_bukan_kartu_samping(): void
    {
        $petugas = $this->petugas();

        // Alat: dialog Tambah + satu dialog Ubah per baris.
        $alat = Alat::firstOrFail();
        $this->actingAs($petugas)
            ->get(route('petugas.alat'))
            ->assertOk()
            ->assertSee('data-dialog-open="tambah-alat"', false)
            ->assertSee('id="ubah-alat-' . $alat->id . '"', false)
            ->assertSee('dialog--form', false)
            ->assertSee('Ubah', false)
            ->assertDontSee('Perbarui');

        // Dokter: tombol aksi "Nonaktifkan", bukan hapus.
        $dokter = \App\Models\Dokter::firstOrFail();
        $this->actingAs($petugas)
            ->get(route('petugas.dokter'))
            ->assertOk()
            ->assertSee('data-dialog-open="tambah-dokter"', false)
            ->assertSee('id="ubah-dokter-' . $dokter->id . '"', false)
            ->assertSee('Nonaktifkan')
            ->assertDontSee('Hapus');

        // Jadwal: dialog untuk jadwal dan layanan.
        $this->actingAs($petugas)
            ->get(route('petugas.jadwal'))
            ->assertOk()
            ->assertSee('data-dialog-open="tambah-jadwal"', false)
            ->assertSee('data-dialog-open="tambah-layanan"', false)
            ->assertSee('dialog--wide', false);
    }

    public function test_dialog_terbuka_otomatis_saat_validasi_gagal(): void
    {
        $petugas = $this->petugas();

        // Kirim form tambah alat tanpa data -> kembali ke halaman dengan error.
        $this->actingAs($petugas)
            ->from(route('petugas.alat'))
            ->post(route('petugas.alat.store'), ['_dialog' => 'tambah-alat'])
            ->assertRedirect(route('petugas.alat'))
            ->assertSessionHasErrors(['kode', 'nama']);

        $this->actingAs($petugas)
            ->get(route('petugas.alat'))
            ->assertOk()
            ->assertSee('data-open-on-load', false)
            ->assertSee('name="_dialog" value="tambah-alat"', false);
    }

    public function test_tambah_alat_lewat_dialog_menyimpan_data(): void
    {
        $petugas = $this->petugas();
        $kategori = \App\Models\KategoriAlat::firstOrFail();

        $this->actingAs($petugas)->post(route('petugas.alat.store'), [
            '_dialog' => 'tambah-alat',
            'kode' => 'M-99',
            'nama' => 'Alat Uji Dialog',
            'kategori_id' => $kategori->id,
            'deskripsi' => 'Alat untuk menguji penyimpanan lewat dialog.',
            'stok_total' => 4,
            'maks_hari' => 3,
        ])->assertRedirect();

        $alat = Alat::where('kode', 'M-99')->firstOrFail();
        $this->assertSame(4, $alat->stok);
        $this->assertTrue($alat->aktif);
    }

    public function test_navbar_menautkan_live_antrian_dan_notifikasi(): void
    {
        $this->actingAs($this->mahasiswaBaru())
            ->get(route('beranda'))
            ->assertOk()
            ->assertSee(route('antrean.live'), false)
            ->assertSee(route('notifikasi'), false);
    }

    public function test_petugas_tidak_bisa_membuka_halaman_mahasiswa(): void
    {
        $this->actingAs($this->petugas())
            ->get(route('beranda'))
            ->assertForbidden();
    }

    public function test_mahasiswa_tidak_bisa_membuka_halaman_petugas(): void
    {
        $this->actingAs($this->mahasiswaBaru())
            ->get(route('petugas.dashboard'))
            ->assertForbidden();
    }

    public function test_status_antrean_aktif_tetap_terpantau_di_live_antrian(): void
    {
        $mhs = $this->mahasiswaBaru();
        $jadwal = JadwalPraktik::with('layanan')->where('aktif', true)->firstOrFail();

        $antrean = app(\App\Services\AntreanService::class)
            ->buat($mhs, $jadwal, 'Pemeriksaan umum', \Carbon\CarbonImmutable::today());

        $this->actingAs($this->petugas())->post(route('petugas.antrean.panggil', $antrean))->assertRedirect();

        $this->assertSame(StatusAntrean::DIPANGGIL, $antrean->fresh()->status);

        $this->actingAs($mhs)
            ->get(route('antrean.live'))
            ->assertOk()
            ->assertSee($antrean->nomor)
            ->assertSee('Dipanggil');
    }
}
