<?php

namespace Tests\Unit;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengumumanModelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_scope_tayang_menampilkan_status_tayang_dan_jadwal_yang_sudah_lewat(): void
    {
        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Tayang Aktif',
            'isi'            => 'Sudah tayang.',
            'tanggal_tayang' => now()->subMinutes(10),
            'peran_sasaran'  => 'semua',
            'status'         => 'tayang',
        ]);

        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Jadwal Sudah Tiba',
            'isi'            => 'Otomatis tayang.',
            'tanggal_tayang' => now()->subMinute(),
            'peran_sasaran'  => 'semua',
            'status'         => 'terjadwal',
        ]);

        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Jadwal Masa Depan',
            'isi'            => 'Belum waktunya.',
            'tanggal_tayang' => now()->addDays(2),
            'peran_sasaran'  => 'semua',
            'status'         => 'terjadwal',
        ]);

        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Masih Draf',
            'isi'            => 'Draf internal.',
            'tanggal_tayang' => now()->subHour(),
            'peran_sasaran'  => 'semua',
            'status'         => 'draf',
        ]);

        $judulAktif = Pengumuman::tayang()->pluck('judul')->all();

        $this->assertContains('Tayang Aktif', $judulAktif);
        $this->assertContains('Jadwal Sudah Tiba', $judulAktif);
        $this->assertNotContains('Jadwal Masa Depan', $judulAktif);
        $this->assertNotContains('Masih Draf', $judulAktif);
    }

    public function test_scope_untuk_peran_memfilter_sasaran_tepat(): void
    {
        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Untuk Semua',
            'isi'            => 'Umum.',
            'tanggal_tayang' => now()->subMinute(),
            'peran_sasaran'  => 'semua',
            'status'         => 'tayang',
        ]);

        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Khusus Pengajar',
            'isi'            => 'Rapat guru.',
            'tanggal_tayang' => now()->subMinute(),
            'peran_sasaran'  => 'pengajar',
            'status'         => 'tayang',
        ]);

        $hasilPengajar = Pengumuman::untukPeran('pengajar')->pluck('judul')->all();
        $hasilSiswa = Pengumuman::untukPeran('siswa')->pluck('judul')->all();

        $this->assertCount(2, $hasilPengajar);
        $this->assertSame(['Untuk Semua'], $hasilSiswa);
    }

    public function test_scope_cari_mensanitasi_karakter_wildcard_dan_mencari_isi(): void
    {
        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Diskon 50% Tryout',
            'isi'            => 'Promo khusus peserta aktif.',
            'tanggal_tayang' => now()->subMinute(),
            'peran_sasaran'  => 'semua',
            'status'         => 'tayang',
        ]);

        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Info Jadwal Normal',
            'isi'            => 'Tanpa potongan.',
            'tanggal_tayang' => now()->subMinute(),
            'peran_sasaran'  => 'semua',
            'status'         => 'tayang',
        ]);

        $this->assertCount(1, Pengumuman::cari('50%')->get());
        $this->assertCount(1, Pengumuman::cari('peserta aktif')->get());
        $this->assertCount(2, Pengumuman::cari('   ')->get());
    }

    public function test_statistik_admin_menghitung_seluruh_status_dengan_akurat(): void
    {
        foreach (['tayang', 'tayang', 'terjadwal', 'draf', 'arsip'] as $index => $status) {
            Pengumuman::create([
                'id_pembuat'     => $this->admin->id,
                'judul'          => "Pengumuman {$index}",
                'isi'            => 'Ringkasan isi.',
                'tanggal_tayang' => now(),
                'peran_sasaran'  => 'semua',
                'status'         => $status,
            ]);
        }

        $stat = Pengumuman::statistikAdmin();

        $this->assertSame(5, $stat['total']);
        $this->assertSame(2, $stat['tayang']);
        $this->assertSame(1, $stat['terjadwal']);
        $this->assertSame(1, $stat['draf']);
        $this->assertSame(1, $stat['arsip']);
    }
}
