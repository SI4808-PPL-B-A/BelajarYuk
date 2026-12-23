<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Testimoni;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi21TestimoniEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->siswa = User::factory()->create(['name' => 'Siswa Edge Case', 'role' => 'siswa']);
    }

    public function test_validasi_menolak_ulasan_spasi_saja_dan_lebih_dari_1000_karakter(): void
    {
        $this->actingAs($this->siswa)
            ->post(route('siswa.testimoni.store'), [
                'ulasan' => '            ',
                'rating' => 5,
            ])
            ->assertSessionHasErrors(['ulasan']);

        $this->actingAs($this->siswa)
            ->post(route('siswa.testimoni.store'), [
                'ulasan' => str_repeat('U', 1001),
                'rating' => 0,
            ])
            ->assertSessionHasErrors(['ulasan', 'rating']);
    }

    public function test_pencarian_kata_kunci_dan_distribusi_rating_tampil_di_galeri_publik(): void
    {
        $pengguna = Pengguna::firstOrCreate(
            ['email' => $this->siswa->email],
            [
                'nama'        => $this->siswa->name,
                'kata_sandi'  => $this->siswa->password,
                'peran'       => 'siswa',
                'dibuat_pada' => now(),
            ]
        );

        Testimoni::create([
            'id_pengguna'     => $pengguna->id_pengguna,
            'ulasan'          => 'Target 100% paham materi fisika dasar bersama BelajarYuk.',
            'rating'          => 5,
            'status_moderasi' => 'disetujui',
            'tayang_pada'     => now(),
        ]);

        Testimoni::create([
            'id_pengguna'     => $pengguna->id_pengguna,
            'ulasan'          => 'Latihan soal bahasa Inggris sangat membantu.',
            'rating'          => 4,
            'status_moderasi' => 'disetujui',
            'tayang_pada'     => now(),
        ]);

        $pengajar = User::factory()->create(['role' => 'pengajar']);

        $this->actingAs($pengajar)
            ->get(route('pengajar.testimoni.index', ['q' => '100%']))
            ->assertOk()
            ->assertSee('Distribusi Penilaian')
            ->assertSee('Target 100% paham materi fisika dasar bersama BelajarYuk.')
            ->assertDontSee('Latihan soal bahasa Inggris sangat membantu.');
    }

    public function test_moderasi_admin_menolak_status_tidak_valid(): void
    {
        $pengguna = Pengguna::firstOrCreate(
            ['email' => $this->siswa->email],
            [
                'nama'        => $this->siswa->name,
                'kata_sandi'  => $this->siswa->password,
                'peran'       => 'siswa',
                'dibuat_pada' => now(),
            ]
        );

        $testimoni = Testimoni::create([
            'id_pengguna'     => $pengguna->id_pengguna,
            'ulasan'          => 'Ulasan valid untuk pengujian status moderasi.',
            'rating'          => 5,
            'status_moderasi' => 'menunggu',
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.testimoni.moderate', $testimoni), [
                'status_moderasi' => 'status_acak',
            ])
            ->assertSessionHasErrors(['status_moderasi']);
    }
}
