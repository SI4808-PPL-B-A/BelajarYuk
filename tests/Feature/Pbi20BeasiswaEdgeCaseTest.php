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
    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->siswa = User::factory()->create(['role' => 'siswa']);
    }

    public function test_validasi_menolak_nama_lebih_150_karakter_dan_url_non_http(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.beasiswa.store'), [
                'nama_program'       => str_repeat('B', 151),
                'tautan_pendaftaran' => 'javascript:alert(1)',
                'status'             => 'dibuka',
            ])
            ->assertSessionHasErrors(['nama_program', 'tautan_pendaftaran']);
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

    public function test_filter_hanya_aktif_di_portal_menyembunyikan_program_tenggat_lewat(): void
    {
        ProgramPendidikan::create([
            'nama_program' => 'Beasiswa Masih Aktif',
            'tenggat'      => now()->addDays(7)->toDateString(),
            'status'       => 'dibuka',
        ]);

        ProgramPendidikan::create([
            'nama_program' => 'Beasiswa Sudah Kadaluarsa',
            'tenggat'      => now()->subDays(4)->toDateString(),
            'status'       => 'dibuka',
        ]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.beasiswa.index', ['hanya_aktif' => 1]))
            ->assertOk()
            ->assertSee('Beasiswa Masih Aktif')
            ->assertDontSee('Beasiswa Sudah Kadaluarsa');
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

    public function test_patch_status_menolak_nilai_tidak_valid_dan_detail_ditutup_404(): void
    {
        $program = ProgramPendidikan::create([
            'nama_program' => 'Program Tertutup',
            'status'       => 'ditutup',
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.beasiswa.status', $program), ['status' => 'salah'])
            ->assertSessionHasErrors(['status']);

        $this->actingAs($this->siswa)
            ->get(route('siswa.beasiswa.show', $program))
            ->assertNotFound();
    }
}
