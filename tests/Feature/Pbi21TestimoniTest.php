<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Testimoni;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi21TestimoniTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pengajar;
    private User $siswaA;
    private User $siswaB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name'  => 'Admin Moderasi',
            'email' => 'admin.testimoni@belajaryuk.com',
            'role'  => 'admin',
        ]);

        $this->pengajar = User::factory()->create([
            'name'  => 'Pengajar Testimoni',
            'email' => 'pengajar.testimoni@belajaryuk.com',
            'role'  => 'pengajar',
        ]);

        $this->siswaA = User::factory()->create([
            'name'  => 'Siswa Pertama',
            'email' => 'siswa.a@belajaryuk.com',
            'role'  => 'siswa',
        ]);

        $this->siswaB = User::factory()->create([
            'name'  => 'Siswa Kedua',
            'email' => 'siswa.b@belajaryuk.com',
            'role'  => 'siswa',
        ]);
    }

    private function buatPenggunaUntuk(User $user): Pengguna
    {
        return Pengguna::firstOrCreate(
            ['email' => $user->email],
            [
                'nama'        => $user->name,
                'kata_sandi'  => $user->password,
                'peran'       => $user->role,
                'dibuat_pada' => now(),
            ]
        );
    }

    private function buatTestimoni(User $user, array $override = []): Testimoni
    {
        $pengguna = $this->buatPenggunaUntuk($user);

        return Testimoni::create(array_merge([
            'id_pengguna'     => $pengguna->id_pengguna,
            'ulasan'          => 'Materi belajar di BelajarYuk sangat mudah dipahami dan tutornya ramah.',
            'rating'          => 5,
            'status_moderasi' => 'menunggu',
            'tayang_pada'     => null,
        ], $override));
    }

    // AC-01: Siswa mengirim testimoni dan rating (1-5)

    public function test_siswa_dapat_mengirim_testimoni_dan_status_awal_menunggu(): void
    {
        $response = $this->actingAs($this->siswaA)->post(route('siswa.testimoni.store'), [
            'ulasan' => 'Aplikasi sangat membantu memahami matematika dan jadwal belajar lebih rapi.',
            'rating' => 5,
        ]);

        $response->assertRedirect(route('siswa.testimoni.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('testimoni', [
            'ulasan'          => 'Aplikasi sangat membantu memahami matematika dan jadwal belajar lebih rapi.',
            'rating'          => 5,
            'status_moderasi' => 'menunggu',
            'tayang_pada'     => null,
        ]);
    }

    public function test_validasi_menolak_ulasan_terlalu_pendek_dan_rating_di_luar_rentang(): void
    {
        $response = $this->actingAs($this->siswaA)->post(route('siswa.testimoni.store'), [
            'ulasan' => 'Pendek',
            'rating' => 6,
        ]);

        $response->assertSessionHasErrors(['ulasan', 'rating']);
        $this->assertDatabaseCount('testimoni', 0);
    }

    // AC-02: Hanya testimoni disetujui yang tampil ke pengguna lain

    public function test_pengguna_lain_hanya_melihat_testimoni_berstatus_disetujui(): void
    {
        $this->buatTestimoni($this->siswaA, [
            'ulasan'          => 'Testimoni resmi yang sudah disetujui admin.',
            'status_moderasi' => 'disetujui',
            'tayang_pada'     => now(),
        ]);

        $this->buatTestimoni($this->siswaA, [
            'ulasan'          => 'Testimoni ini masih menunggu persetujuan admin.',
            'status_moderasi' => 'menunggu',
        ]);

        $this->buatTestimoni($this->siswaA, [
            'ulasan'          => 'Testimoni ini ditolak karena melanggar aturan.',
            'status_moderasi' => 'ditolak',
        ]);

        $this->actingAs($this->siswaB)
            ->get(route('siswa.testimoni.index'))
            ->assertOk()
            ->assertSee('Testimoni resmi yang sudah disetujui admin.')
            ->assertDontSee('Testimoni ini masih menunggu persetujuan admin.')
            ->assertDontSee('Testimoni ini ditolak karena melanggar aturan.');

        $this->actingAs($this->pengajar)
            ->get(route('pengajar.testimoni.index'))
            ->assertOk()
            ->assertSee('Testimoni resmi yang sudah disetujui admin.')
            ->assertDontSee('Testimoni ini masih menunggu persetujuan admin.');
    }

    // AC-03: Siswa dapat mengubah dan menghapus testimoni miliknya sendiri (bukan milik orang lain)

    public function test_siswa_dapat_mengubah_testimoni_sendiri_dan_kembali_menunggu_moderasi(): void
    {
        $testimoni = $this->buatTestimoni($this->siswaA, [
            'status_moderasi' => 'disetujui',
            'tayang_pada'     => now(),
        ]);

        $response = $this->actingAs($this->siswaA)->put(route('siswa.testimoni.update', $testimoni), [
            'ulasan' => 'Ulasan diperbarui dengan masukan tambahan untuk fitur kuis.',
            'rating' => 4,
        ]);

        $response->assertRedirect(route('siswa.testimoni.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('testimoni', [
            'id_testimoni'    => $testimoni->id_testimoni,
            'ulasan'          => 'Ulasan diperbarui dengan masukan tambahan untuk fitur kuis.',
            'rating'          => 4,
            'status_moderasi' => 'menunggu',
            'tayang_pada'     => null,
        ]);
    }

    public function test_siswa_dapat_menghapus_testimoni_miliknya_sendiri(): void
    {
        $testimoni = $this->buatTestimoni($this->siswaA);

        $this->actingAs($this->siswaA)
            ->delete(route('siswa.testimoni.destroy', $testimoni))
            ->assertRedirect(route('siswa.testimoni.index'));

        $this->assertDatabaseMissing('testimoni', [
            'id_testimoni' => $testimoni->id_testimoni,
        ]);
    }

    public function test_siswa_diblokir_403_saat_mengubah_atau_menghapus_testimoni_siswa_lain(): void
    {
        $testimoniMilikA = $this->buatTestimoni($this->siswaA);

        $this->actingAs($this->siswaB)
            ->put(route('siswa.testimoni.update', $testimoniMilikA), [
                'ulasan' => 'Percobaan ubah paksa oleh siswa lain yang tidak berhak.',
                'rating' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($this->siswaB)
            ->delete(route('siswa.testimoni.destroy', $testimoniMilikA))
            ->assertForbidden();

        $this->assertDatabaseHas('testimoni', [
            'id_testimoni' => $testimoniMilikA->id_testimoni,
        ]);
    }

    // AC-04: Admin melihat, memfilter, memoderasi (setujui/tolak), dan menghapus testimoni

    public function test_admin_dapat_melihat_dan_memfilter_testimoni(): void
    {
        $this->buatTestimoni($this->siswaA, [
            'ulasan'          => 'Ulasan bintang lima untuk filter admin.',
            'rating'          => 5,
            'status_moderasi' => 'disetujui',
            'tayang_pada'     => now(),
        ]);

        $this->buatTestimoni($this->siswaB, [
            'ulasan'          => 'Ulasan bintang dua masih menunggu.',
            'rating'          => 2,
            'status_moderasi' => 'menunggu',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.testimoni.index', ['status' => 'menunggu']))
            ->assertOk()
            ->assertSee('Ulasan bintang dua masih menunggu.')
            ->assertDontSee('Ulasan bintang lima untuk filter admin.');

        $this->actingAs($this->admin)
            ->get(route('admin.testimoni.index', ['rating' => 5]))
            ->assertOk()
            ->assertSee('Ulasan bintang lima untuk filter admin.')
            ->assertDontSee('Ulasan bintang dua masih menunggu.');
    }

    public function test_admin_dapat_menyetujui_testimoni_dan_mengisi_tayang_pada(): void
    {
        $testimoni = $this->buatTestimoni($this->siswaA, ['status_moderasi' => 'menunggu']);

        $response = $this->actingAs($this->admin)->patch(route('admin.testimoni.moderate', $testimoni), [
            'status_moderasi' => 'disetujui',
        ]);

        $response->assertRedirect(route('admin.testimoni.index'))
            ->assertSessionHasNoErrors();

        $testimoni->refresh();
        $this->assertSame('disetujui', $testimoni->status_moderasi);
        $this->assertNotNull($testimoni->tayang_pada);
    }

    public function test_admin_dapat_menolak_testimoni_dan_mengosongkan_tayang_pada(): void
    {
        $testimoni = $this->buatTestimoni($this->siswaA, [
            'status_moderasi' => 'disetujui',
            'tayang_pada'     => now(),
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.testimoni.moderate', $testimoni), [
                'status_moderasi' => 'ditolak',
            ])
            ->assertRedirect(route('admin.testimoni.index'));

        $testimoni->refresh();
        $this->assertSame('ditolak', $testimoni->status_moderasi);
        $this->assertNull($testimoni->tayang_pada);
    }

    public function test_admin_dapat_menghapus_testimoni(): void
    {
        $testimoni = $this->buatTestimoni($this->siswaA);

        $this->actingAs($this->admin)
            ->delete(route('admin.testimoni.destroy', $testimoni))
            ->assertRedirect(route('admin.testimoni.index'));

        $this->assertDatabaseMissing('testimoni', [
            'id_testimoni' => $testimoni->id_testimoni,
        ]);
    }

    // Security & RBAC

    public function test_guest_diarahkan_ke_login_saat_mengakses_halaman_testimoni(): void
    {
        $this->get(route('admin.testimoni.index'))->assertRedirect(route('login'));
        $this->get(route('siswa.testimoni.index'))->assertRedirect(route('login'));
        $this->get(route('pengajar.testimoni.index'))->assertRedirect(route('login'));
    }

    public function test_siswa_dan_pengajar_diblokir_403_pada_rute_moderasi_admin(): void
    {
        $testimoni = $this->buatTestimoni($this->siswaA);

        $this->actingAs($this->siswaA)->get(route('admin.testimoni.index'))->assertForbidden();
        $this->actingAs($this->siswaA)->patch(route('admin.testimoni.moderate', $testimoni), [
            'status_moderasi' => 'disetujui',
        ])->assertForbidden();
        $this->actingAs($this->siswaA)->delete(route('admin.testimoni.destroy', $testimoni))->assertForbidden();

        $this->actingAs($this->pengajar)->get(route('admin.testimoni.index'))->assertForbidden();
        $this->actingAs($this->pengajar)->patch(route('admin.testimoni.moderate', $testimoni), [
            'status_moderasi' => 'disetujui',
        ])->assertForbidden();
    }
}
