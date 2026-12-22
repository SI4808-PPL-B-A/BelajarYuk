<?php

namespace Tests\Feature;

use App\Models\JenjangPendidikan;
use App\Models\MataPelajaran;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JenjangPendidikanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    // ------------------------------------------------------------------ index

    public function test_dapat_melihat_daftar_jenjang_pendidikan(): void
    {
        JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);
        JenjangPendidikan::create(['nama' => 'SMP', 'urutan' => 2]);

        $response = $this->getJson('/jenjang');

        $response->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['nama' => 'SD'])
            ->assertJsonFragment(['nama' => 'SMP']);
    }

    // ------------------------------------------------------------------ store

    public function test_admin_dapat_menambahkan_jenjang_pendidikan(): void
    {
        $payload = [
            'nama'      => 'SMA',
            'deskripsi' => 'Sekolah Menengah Atas',
            'urutan'    => 3,
        ];

        $response = $this->postJson('/jenjang', $payload);

        $response->assertCreated()
            ->assertJsonFragment(['nama' => 'SMA']);

        $this->assertDatabaseHas('jenjang_pendidikan', ['nama' => 'SMA']);
    }

    public function test_validasi_gagal_jika_nama_kosong(): void
    {
        $response = $this->postJson('/jenjang', ['urutan' => 1]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['nama']);
    }

    public function test_validasi_gagal_jika_urutan_kosong(): void
    {
        $response = $this->postJson('/jenjang', ['nama' => 'SD']);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['urutan']);
    }

    public function test_validasi_gagal_jika_nama_jenjang_duplikat(): void
    {
        JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);

        $this->postJson('/jenjang', ['nama' => 'SD', 'urutan' => 2])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama']);
    }

    // ------------------------------------------------------------------ show

    public function test_dapat_melihat_detail_satu_jenjang_pendidikan(): void
    {
        $jenjang = JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);

        $response = $this->getJson('/jenjang/' . $jenjang->id_jenjang);

        $response->assertOk()
            ->assertJsonFragment(['nama' => 'SD']);
    }

    public function test_mengembalikan_404_jika_jenjang_tidak_ditemukan(): void
    {
        $this->getJson('/jenjang/999')->assertNotFound();
    }

    // ------------------------------------------------------------------ update

    public function test_admin_dapat_mengubah_informasi_jenjang_pendidikan(): void
    {
        $jenjang = JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);

        $response = $this->putJson('/jenjang/' . $jenjang->id_jenjang, [
            'nama'      => 'SD (diperbarui)',
            'deskripsi' => 'Sekolah Dasar',
            'urutan'    => 1,
        ]);

        $response->assertOk()
            ->assertJsonFragment(['nama' => 'SD (diperbarui)']);

        $this->assertDatabaseHas('jenjang_pendidikan', ['nama' => 'SD (diperbarui)']);
    }

    // ------------------------------------------------------------------ destroy

    public function test_admin_dapat_menghapus_jenjang_pendidikan_yang_tidak_digunakan(): void
    {
        $jenjang = JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);

        $response = $this->deleteJson('/jenjang/' . $jenjang->id_jenjang);

        $response->assertOk()
            ->assertJsonFragment(['message' => 'Jenjang pendidikan berhasil dihapus.']);

        $this->assertDatabaseMissing('jenjang_pendidikan', ['id_jenjang' => $jenjang->id_jenjang]);
    }

    public function test_hapus_jenjang_ditolak_jika_masih_ada_mata_pelajaran_terkait(): void
    {
        $jenjang = JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);
        MataPelajaran::create([
            'kode'       => 'MTK-SD',
            'nama'       => 'Matematika SD',
            'id_jenjang' => $jenjang->id_jenjang,
        ]);

        $response = $this->deleteJson('/jenjang/' . $jenjang->id_jenjang);

        $response->assertUnprocessable()
            ->assertJsonFragment(['message' => 'Jenjang pendidikan tidak dapat dihapus karena masih memiliki mata pelajaran terkait.']);

        $this->assertDatabaseHas('jenjang_pendidikan', ['id_jenjang' => $jenjang->id_jenjang]);
    }

    public function test_hapus_jenjang_ditolak_jika_masih_digunakan_siswa(): void
    {
        $jenjang = JenjangPendidikan::create(['nama' => 'SMP', 'urutan' => 2]);
        $siswa = User::factory()->create(['role' => 'siswa'])->siswa;
        $siswa->update(['id_jenjang' => $jenjang->id_jenjang]);

        $this->deleteJson('/jenjang/'.$jenjang->id_jenjang)
            ->assertUnprocessable()
            ->assertJsonFragment([
                'message' => 'Jenjang pendidikan tidak dapat dihapus karena masih digunakan oleh siswa terdaftar.',
            ]);

        $this->assertDatabaseHas('jenjang_pendidikan', ['id_jenjang' => $jenjang->id_jenjang]);
        $this->assertDatabaseHas('siswa', [
            'id_siswa' => $siswa->id_siswa,
            'id_jenjang' => $jenjang->id_jenjang,
        ]);
    }

    public function test_siswa_tidak_dapat_mengelola_jenjang_pendidikan(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'siswa']))
            ->postJson('/jenjang', ['nama' => 'SMA', 'urutan' => 3])
            ->assertForbidden();
    }
}

