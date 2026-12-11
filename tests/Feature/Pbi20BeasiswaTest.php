<?php

namespace Tests\Feature;

use App\Models\ProgramPendidikan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi20BeasiswaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pengajar;
    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'email' => 'admin.beasiswa@belajaryuk.com',
            'role'  => 'admin',
        ]);

        $this->pengajar = User::factory()->create([
            'email' => 'pengajar.beasiswa@belajaryuk.com',
            'role'  => 'pengajar',
        ]);

        $this->siswa = User::factory()->create([
            'email' => 'siswa.beasiswa@belajaryuk.com',
            'role'  => 'siswa',
        ]);
    }

    private function buatProgram(array $override = []): ProgramPendidikan
    {
        return ProgramPendidikan::create(array_merge([
            'nama_program'       => 'Beasiswa Prestasi Nusantara 2026',
            'deskripsi'          => 'Bantuan biaya pendidikan penuh bagi siswa berprestasi.',
            'persyaratan'        => 'Minimal nilai rata-rata 85 dan aktif belajar.',
            'tenggat'            => now()->addDays(30)->toDateString(),
            'tautan_pendaftaran' => 'https://beasiswa.nusantara.id/daftar',
            'status'             => 'dibuka',
        ], $override));
    }

    // AC-01: Admin menambahkan data beasiswa & program (POST)

    public function test_admin_dapat_menambahkan_program_beasiswa(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.beasiswa.store'), [
            'nama_program'       => 'Beasiswa Unggulan Pelajar',
            'deskripsi'          => 'Program beasiswa penuh tingkat SMP dan SMA.',
            'persyaratan'        => 'Melampirkan rapor semester terakhir.',
            'tenggat'            => '2026-12-31',
            'tautan_pendaftaran' => 'https://unggulan.belajaryuk.id/apply',
            'status'             => 'dibuka',
        ]);

        $response->assertRedirect(route('admin.beasiswa.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('program_pendidikan', [
            'nama_program' => 'Beasiswa Unggulan Pelajar',
            'status'       => 'dibuka',
        ]);
    }

    public function test_validasi_menolak_nama_kosong_status_tidak_valid_dan_url_tidak_valid(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.beasiswa.store'), [
            'nama_program'       => '',
            'tautan_pendaftaran' => 'bukan-url-valid',
            'status'             => 'tidak_valid',
        ]);

        $response->assertSessionHasErrors([
            'nama_program',
            'tautan_pendaftaran',
            'status',
        ]);

        $this->assertDatabaseCount('program_pendidikan', 0);
    }

    // AC-02: Admin melihat, memfilter, dan mencari daftar beasiswa (GET)

    public function test_admin_dapat_melihat_daftar_dan_statistik_beasiswa(): void
    {
        $this->buatProgram(['nama_program' => 'Beasiswa Terbuka', 'status' => 'dibuka']);
        $this->buatProgram(['nama_program' => 'Beasiswa Arsip Lama', 'status' => 'arsip']);

        $response = $this->actingAs($this->admin)->get(route('admin.beasiswa.index'));

        $response->assertOk()
            ->assertSee('Beasiswa Terbuka')
            ->assertSee('Beasiswa Arsip Lama');
    }

    public function test_admin_dapat_memfilter_dan_mencari_beasiswa(): void
    {
        $this->buatProgram(['nama_program' => 'Beasiswa Sains Nasional', 'status' => 'dibuka']);
        $this->buatProgram(['nama_program' => 'Program Seni Daerah', 'status' => 'ditutup']);

        $responseFilter = $this->actingAs($this->admin)->get(route('admin.beasiswa.index', [
            'status' => 'ditutup',
        ]));

        $responseFilter->assertOk()
            ->assertSee('Program Seni Daerah')
            ->assertDontSee('Beasiswa Sains Nasional');

        $responseSearch = $this->actingAs($this->admin)->get(route('admin.beasiswa.index', [
            'q' => 'Sains',
        ]));

        $responseSearch->assertOk()
            ->assertSee('Beasiswa Sains Nasional')
            ->assertDontSee('Program Seni Daerah');
    }

    // AC-03: Admin memperbarui informasi & status beasiswa (PUT & PATCH)

    public function test_admin_dapat_mengubah_informasi_program_beasiswa(): void
    {
        $program = $this->buatProgram();

        $response = $this->actingAs($this->admin)->put(route('admin.beasiswa.update', $program), [
            'nama_program'       => 'Beasiswa Prestasi Nusantara Revisi',
            'deskripsi'          => 'Deskripsi terbaru.',
            'persyaratan'        => 'Syarat terbaru.',
            'tenggat'            => '2027-01-15',
            'tautan_pendaftaran' => 'https://beasiswa.nusantara.id/v2',
            'status'             => 'ditutup',
        ]);

        $response->assertRedirect(route('admin.beasiswa.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('program_pendidikan', [
            'id_program'   => $program->id_program,
            'nama_program' => 'Beasiswa Prestasi Nusantara Revisi',
            'status'       => 'ditutup',
        ]);
    }

    public function test_admin_dapat_mengubah_status_program_secara_cepat(): void
    {
        $program = $this->buatProgram(['status' => 'dibuka']);

        $response = $this->actingAs($this->admin)->patch(route('admin.beasiswa.status', $program), [
            'status' => 'arsip',
        ]);

        $response->assertRedirect(route('admin.beasiswa.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('program_pendidikan', [
            'id_program' => $program->id_program,
            'status'     => 'arsip',
        ]);
    }

    // AC-04: Admin menghapus program beasiswa (DELETE)

    public function test_admin_dapat_menghapus_program_beasiswa(): void
    {
        $program = $this->buatProgram();

        $response = $this->actingAs($this->admin)->delete(route('admin.beasiswa.destroy', $program));

        $response->assertRedirect(route('admin.beasiswa.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('program_pendidikan', [
            'id_program' => $program->id_program,
        ]);
    }

    // AC-05: Siswa & Pengajar melihat daftar dan detail program yang sedang dibuka

    public function test_siswa_hanya_melihat_beasiswa_berstatus_dibuka(): void
    {
        $this->buatProgram(['nama_program' => 'Beasiswa Aktif Siswa', 'status' => 'dibuka']);
        $this->buatProgram(['nama_program' => 'Beasiswa Sudah Ditutup', 'status' => 'ditutup']);
        $this->buatProgram(['nama_program' => 'Beasiswa Diarsipkan', 'status' => 'arsip']);

        $response = $this->actingAs($this->siswa)->get(route('siswa.beasiswa.index'));

        $response->assertOk()
            ->assertSee('Beasiswa Aktif Siswa')
            ->assertDontSee('Beasiswa Sudah Ditutup')
            ->assertDontSee('Beasiswa Diarsipkan');
    }

    public function test_siswa_dapat_melihat_detail_beasiswa_dibuka_dan_diblokir_404_untuk_arsip(): void
    {
        $terbuka = $this->buatProgram(['nama_program' => 'Beasiswa Olimpiade', 'status' => 'dibuka']);
        $arsip = $this->buatProgram(['nama_program' => 'Beasiswa Lama', 'status' => 'arsip']);

        $this->actingAs($this->siswa)
            ->get(route('siswa.beasiswa.show', $terbuka))
            ->assertOk()
            ->assertSee('Beasiswa Olimpiade')
            ->assertSee($terbuka->persyaratan);

        $this->actingAs($this->siswa)
            ->get(route('siswa.beasiswa.show', $arsip))
            ->assertNotFound();
    }

    public function test_pengajar_dapat_melihat_daftar_dan_detail_beasiswa_dibuka(): void
    {
        $terbuka = $this->buatProgram(['nama_program' => 'Program Riset Pelajar', 'status' => 'dibuka']);

        $this->actingAs($this->pengajar)
            ->get(route('pengajar.beasiswa.index'))
            ->assertOk()
            ->assertSee('Program Riset Pelajar');

        $this->actingAs($this->pengajar)
            ->get(route('pengajar.beasiswa.show', $terbuka))
            ->assertOk()
            ->assertSee('Program Riset Pelajar');
    }

    // Security & Otorisasi Peran (RBAC)

    public function test_guest_diarahkan_ke_login_saat_mengakses_halaman_beasiswa(): void
    {
        $this->get(route('admin.beasiswa.index'))->assertRedirect(route('login'));
        $this->get(route('siswa.beasiswa.index'))->assertRedirect(route('login'));
        $this->get(route('pengajar.beasiswa.index'))->assertRedirect(route('login'));
    }

    public function test_siswa_dan_pengajar_diblokir_403_pada_rute_admin_beasiswa(): void
    {
        $program = $this->buatProgram();

        $this->actingAs($this->siswa)->get(route('admin.beasiswa.index'))->assertForbidden();
        $this->actingAs($this->siswa)->post(route('admin.beasiswa.store'), [
            'nama_program' => 'Ilegal',
            'status'       => 'dibuka',
        ])->assertForbidden();
        $this->actingAs($this->siswa)->delete(route('admin.beasiswa.destroy', $program))->assertForbidden();

        $this->actingAs($this->pengajar)->get(route('admin.beasiswa.index'))->assertForbidden();
        $this->actingAs($this->pengajar)->patch(route('admin.beasiswa.status', $program), [
            'status' => 'ditutup',
        ])->assertForbidden();
    }
}
