<?php

namespace Tests\Feature;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi19PengumumanEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pengajar;
    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->pengajar = User::factory()->create(['role' => 'pengajar']);
        $this->siswa = User::factory()->create(['role' => 'siswa']);
    }

    public function test_validasi_menolak_judul_kosong_dan_melebihi_150_karakter(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.pengumuman.store'), [
                'judul'          => '   ',
                'isi'            => '   ',
                'tanggal_tayang' => 'bukan-tanggal',
                'peran_sasaran'  => 'invalid',
            ])
            ->assertSessionHasErrors(['judul', 'isi', 'tanggal_tayang', 'peran_sasaran']);

        $this->actingAs($this->admin)
            ->post(route('admin.pengumuman.store'), [
                'judul'          => str_repeat('A', 151),
                'isi'            => 'Isi pengumuman valid.',
                'tanggal_tayang' => now()->format('Y-m-d H:i:s'),
                'peran_sasaran'  => 'semua',
            ])
            ->assertSessionHasErrors(['judul']);
    }

    public function test_status_otomatis_menjadi_jadwal_jika_tanggal_di_masa_depan(): void
    {
        $masaDepan = now()->addDays(3)->format('Y-m-d H:i:s');

        $this->actingAs($this->admin)
            ->post(route('admin.pengumuman.store'), [
                'judul'          => '  Jadwal Libur Semester  ',
                'isi'            => '  Libur dimulai minggu depan.  ',
                'tanggal_tayang' => $masaDepan,
                'peran_sasaran'  => 'semua',
            ])
            ->assertRedirect(route('admin.pengumuman.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pengumuman', [
            'judul'  => 'Jadwal Libur Semester',
            'isi'    => 'Libur dimulai minggu depan.',
            'status' => 'terjadwal',
        ]);
    }

    public function test_admin_dapat_memfilter_status_sasaran_dan_pencarian_wildcard(): void
    {
        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Target 100% Lulus',
            'isi'            => 'Pembahasan soal tryout.',
            'tanggal_tayang' => now()->subHour(),
            'peran_sasaran'  => 'siswa',
            'status'         => 'tayang',
        ]);

        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Rapat Dewan Guru',
            'isi'            => 'Agenda rapat semester.',
            'tanggal_tayang' => now()->subHour(),
            'peran_sasaran'  => 'pengajar',
            'status'         => 'draf',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.pengumuman.index', ['search' => '100%', 'sasaran' => 'siswa', 'status' => 'tayang']))
            ->assertOk()
            ->assertSee('Target 100% Lulus')
            ->assertDontSee('Rapat Dewan Guru');
    }

    public function test_validasi_menolak_status_tidak_valid_pada_patch(): void
    {
        $pengumuman = Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Uji Status',
            'isi'            => 'Konten uji.',
            'tanggal_tayang' => now(),
            'peran_sasaran'  => 'semua',
            'status'         => 'tayang',
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.pengumuman.status', $pengumuman->id_pengumuman), [
                'status' => 'tidak_dikenal',
            ])
            ->assertSessionHasErrors(['status']);
    }

    public function test_pengajar_hanya_melihat_pengumuman_untuk_pengajar_dan_semua(): void
    {
        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Info Kurikulum Pengajar',
            'isi'            => 'Detail kurikulum.',
            'tanggal_tayang' => now()->subHour(),
            'peran_sasaran'  => 'pengajar',
            'status'         => 'tayang',
        ]);

        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Khusus Siswa Saja',
            'isi'            => 'Untuk siswa.',
            'tanggal_tayang' => now()->subHour(),
            'peran_sasaran'  => 'siswa',
            'status'         => 'tayang',
        ]);

        $this->actingAs($this->pengajar)
            ->get(route('pengajar.pengumuman'))
            ->assertOk()
            ->assertSee('Info Kurikulum Pengajar')
            ->assertDontSee('Khusus Siswa Saja');
    }

    public function test_pengajar_diblokir_403_pada_rute_admin_pengumuman(): void
    {
        $this->actingAs($this->pengajar)
            ->get(route('admin.pengumuman.index'))
            ->assertForbidden();

        $this->actingAs($this->pengajar)
            ->post(route('admin.pengumuman.store'), [
                'judul'          => 'Percobaan Ilegal',
                'isi'            => 'Tidak diizinkan.',
                'tanggal_tayang' => now()->format('Y-m-d H:i:s'),
                'peran_sasaran'  => 'semua',
            ])
            ->assertForbidden();
    }

    public function test_sidebar_informasi_publik_mengarah_ke_rute_dedikasi_sesuai_peran(): void
    {
        $sidebarAdmin = $this->actingAs($this->admin)->get(route('admin.pengumuman.index'));
        $sidebarAdmin->assertOk()
            ->assertSee('data-grup-id="informasi-publik"', false)
            ->assertSee('href="' . route('admin.pengumuman.index') . '"', false)
            ->assertSee('href="' . route('admin.beasiswa.index') . '"', false)
            ->assertSee('href="' . route('admin.testimoni.index') . '"', false)
            ->assertDontSee('href="' . route('pengumuman.index') . '"', false);

        $sidebarPengajar = $this->actingAs($this->pengajar)->get(route('pengajar.pengumuman'));
        $sidebarPengajar->assertOk()
            ->assertSee('href="' . route('pengajar.pengumuman') . '"', false)
            ->assertSee('href="' . route('pengajar.beasiswa.index') . '"', false)
            ->assertSee('href="' . route('pengajar.testimoni.index') . '"', false)
            ->assertDontSee('href="' . route('pengumuman.index') . '"', false);

        $sidebarSiswa = $this->actingAs($this->siswa)->get(route('siswa.pengumuman'));
        $sidebarSiswa->assertOk()
            ->assertSee('href="' . route('siswa.pengumuman') . '"', false)
            ->assertSee('href="' . route('siswa.beasiswa.index') . '"', false)
            ->assertSee('href="' . route('siswa.testimoni.index') . '"', false)
            ->assertDontSee('href="' . route('pengumuman.index') . '"', false);
    }
}
