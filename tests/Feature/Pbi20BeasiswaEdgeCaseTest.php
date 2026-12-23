<?php

namespace Tests\Feature;

use App\Models\ProgramPendidikan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi20BeasiswaEdgeCaseTest extends TestCase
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

    public function test_validasi_menolak_nama_lebih_150_karakter_dan_url_non_http_atau_ftp(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.beasiswa.store'), [
                'nama_program'       => str_repeat('B', 151),
                'tautan_pendaftaran' => 'javascript:alert(1)',
                'status'             => 'dibuka',
            ])
            ->assertSessionHasErrors(['nama_program', 'tautan_pendaftaran']);

        $this->actingAs($this->admin)
            ->post(route('admin.beasiswa.store'), [
                'nama_program'       => 'Beasiswa FTP Tidak Valid',
                'tautan_pendaftaran' => 'ftp://beasiswa.contoh.id/daftar',
                'status'             => 'dibuka',
            ])
            ->assertSessionHasErrors(['tautan_pendaftaran']);
    }

    public function test_input_nama_dan_tautan_dibersihkan_spasi_berlebih(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.beasiswa.store'), [
                'nama_program'       => '   Beasiswa Riset 2026   ',
                'deskripsi'          => '   Deskripsi bersih   ',
                'tautan_pendaftaran' => '  https://riset.belajaryuk.id  ',
                'status'             => 'dibuka',
            ])
            ->assertRedirect(route('admin.beasiswa.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('program_pendidikan', [
            'nama_program'       => 'Beasiswa Riset 2026',
            'deskripsi'          => 'Deskripsi bersih',
            'tautan_pendaftaran' => 'https://riset.belajaryuk.id',
        ]);
    }

    public function test_perilaku_tenggat_lewat_hari_ini_dan_kosong_konsisten_di_portal(): void
    {
        $lewat = ProgramPendidikan::create([
            'nama_program'       => 'Beasiswa Tenggat Lewat',
            'tenggat'            => now()->subDays(2)->toDateString(),
            'tautan_pendaftaran' => 'https://lewat.belajaryuk.id',
            'status'             => 'dibuka',
        ]);

        $hariIni = ProgramPendidikan::create([
            'nama_program'       => 'Beasiswa Tenggat Hari Ini',
            'tenggat'            => now()->toDateString(),
            'tautan_pendaftaran' => 'https://hariini.belajaryuk.id',
            'status'             => 'dibuka',
        ]);

        $kosong = ProgramPendidikan::create([
            'nama_program'       => 'Beasiswa Tanpa Tenggat',
            'tenggat'            => null,
            'tautan_pendaftaran' => 'https://fleksibel.belajaryuk.id',
            'status'             => 'dibuka',
        ]);

        // Filter hanya_aktif menyembunyikan tenggat lewat, tetapi tetap menampilkan hari ini dan tanpa tenggat
        $this->actingAs($this->siswa)
            ->get(route('siswa.beasiswa.index', ['hanya_aktif' => 1]))
            ->assertOk()
            ->assertSee('Beasiswa Tenggat Hari Ini')
            ->assertSee('Beasiswa Tanpa Tenggat')
            ->assertDontSee('Beasiswa Tenggat Lewat');

        // Detail tenggat lewat menonaktifkan tombol daftar
        $this->actingAs($this->siswa)
            ->get(route('siswa.beasiswa.show', $lewat))
            ->assertOk()
            ->assertSee('Status: Tenggat Lewat')
            ->assertSee('Pendaftaran Berakhir')
            ->assertDontSee('Daftar Sekarang');

        // Detail tenggat hari ini tetap aktif
        $this->actingAs($this->siswa)
            ->get(route('siswa.beasiswa.show', $hariIni))
            ->assertOk()
            ->assertSee('Berakhir hari ini')
            ->assertSee('Daftar Sekarang');

        // Detail tanpa tenggat tetap aktif
        $this->actingAs($this->siswa)
            ->get(route('siswa.beasiswa.show', $kosong))
            ->assertOk()
            ->assertSee('Tanpa batas waktu')
            ->assertSee('Daftar Sekarang');
    }

    public function test_admin_filter_tenggat_dan_pencarian_wildcard_persen(): void
    {
        ProgramPendidikan::create([
            'nama_program' => 'Beasiswa 100% Gratis',
            'tenggat'      => now()->addDays(5)->toDateString(),
            'status'       => 'dibuka',
        ]);

        ProgramPendidikan::create([
            'nama_program' => 'Program Reguler Lewat',
            'tenggat'      => now()->subDays(2)->toDateString(),
            'status'       => 'dibuka',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.beasiswa.index', ['q' => '100%', 'tenggat' => 'aktif']))
            ->assertOk()
            ->assertSee('Beasiswa 100% Gratis')
            ->assertDontSee('Program Reguler Lewat');

        $this->actingAs($this->admin)
            ->get(route('admin.beasiswa.index', ['tenggat' => 'lewat']))
            ->assertOk()
            ->assertSee('Program Reguler Lewat')
            ->assertDontSee('Beasiswa 100% Gratis');
    }

    public function test_rbac_lengkap_menolak_put_patch_post_delete_dan_tidak_mengubah_database(): void
    {
        $program = ProgramPendidikan::create([
            'nama_program' => 'Program Asli Terlindungi',
            'status'       => 'dibuka',
        ]);

        foreach ([$this->siswa, $this->pengajar] as $nonAdmin) {
            $this->actingAs($nonAdmin)
                ->post(route('admin.beasiswa.store'), [
                    'nama_program' => 'Program Ilegal',
                    'status'       => 'dibuka',
                ])
                ->assertForbidden();

            $this->actingAs($nonAdmin)
                ->put(route('admin.beasiswa.update', $program), [
                    'nama_program' => 'Diubah Paksa',
                    'status'       => 'ditutup',
                ])
                ->assertForbidden();

            $this->actingAs($nonAdmin)
                ->patch(route('admin.beasiswa.status', $program), [
                    'status' => 'arsip',
                ])
                ->assertForbidden();

            $this->actingAs($nonAdmin)
                ->delete(route('admin.beasiswa.destroy', $program))
                ->assertForbidden();
        }

        $this->assertDatabaseCount('program_pendidikan', 1);
        $this->assertDatabaseHas('program_pendidikan', [
            'id_program'   => $program->id_program,
            'nama_program' => 'Program Asli Terlindungi',
            'status'       => 'dibuka',
        ]);
    }

    public function test_patch_status_menolak_nilai_tidak_valid_dan_detail_ditutup_arsip_404_untuk_semua_portal(): void
    {
        $ditutup = ProgramPendidikan::create(['nama_program' => 'Program Tertutup', 'status' => 'ditutup']);
        $arsip = ProgramPendidikan::create(['nama_program' => 'Program Arsip', 'status' => 'arsip']);

        $this->actingAs($this->admin)
            ->patch(route('admin.beasiswa.status', $ditutup), ['status' => 'salah'])
            ->assertSessionHasErrors(['status']);

        $this->actingAs($this->siswa)->get(route('siswa.beasiswa.show', $ditutup))->assertNotFound();
        $this->actingAs($this->siswa)->get(route('siswa.beasiswa.show', $arsip))->assertNotFound();
        $this->actingAs($this->pengajar)->get(route('pengajar.beasiswa.show', $ditutup))->assertNotFound();
        $this->actingAs($this->pengajar)->get(route('pengajar.beasiswa.show', $arsip))->assertNotFound();
    }
}
