<?php

namespace Tests\Feature;

use App\Models\JenjangPendidikan;
use App\Models\Bab;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MataPelajaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    private function buatJenjang(string $nama = 'SD', int $urutan = 1): JenjangPendidikan
    {
        return JenjangPendidikan::create(['nama' => $nama, 'urutan' => $urutan]);
    }

    // ------------------------------------------------------------------ index

    public function test_dapat_melihat_daftar_mata_pelajaran_beserta_jenjangnya(): void
    {
        $jenjang = $this->buatJenjang();
        MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'id_jenjang' => $jenjang->id_jenjang]);
        MataPelajaran::create(['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'id_jenjang' => $jenjang->id_jenjang]);

        $response = $this->getJson('/mapel');

        $response->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['nama' => 'Matematika'])
            ->assertJsonFragment(['nama' => 'Bahasa Indonesia']);
    }

    // ------------------------------------------------------------------ store

    public function test_admin_dapat_menambahkan_mata_pelajaran(): void
    {
        $jenjang = $this->buatJenjang();

        $payload = [
            'kode'       => 'IPA',
            'nama'       => 'Ilmu Pengetahuan Alam',
            'id_jenjang' => $jenjang->id_jenjang,
        ];

        $response = $this->postJson('/mapel', $payload);

        $response->assertCreated()
            ->assertJsonFragment(['nama' => 'Ilmu Pengetahuan Alam'])
            ->assertJsonPath('jenjang.nama', 'SD');

        $this->assertDatabaseHas('mata_pelajaran', ['kode' => 'IPA']);
    }

    public function test_validasi_gagal_jika_kode_duplikat(): void
    {
        $jenjang = $this->buatJenjang();
        MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'id_jenjang' => $jenjang->id_jenjang]);

        $response = $this->postJson('/mapel', [
            'kode'       => 'MTK',
            'nama'       => 'Matematika Lain',
            'id_jenjang' => $jenjang->id_jenjang,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['kode']);
    }

    public function test_validasi_gagal_jika_jenjang_tidak_ada(): void
    {
        $response = $this->postJson('/mapel', [
            'kode'       => 'MTK',
            'nama'       => 'Matematika',
            'id_jenjang' => 999,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['id_jenjang']);
    }

    public function test_filter_jenjang_menolak_id_yang_tidak_ada(): void
    {
        $this->getJson('/mapel?id_jenjang=999')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_jenjang']);
    }

    // ------------------------------------------------------------------ show

    public function test_dapat_melihat_detail_satu_mata_pelajaran(): void
    {
        $jenjang = $this->buatJenjang();
        $mapel   = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'id_jenjang' => $jenjang->id_jenjang]);

        $response = $this->getJson('/mapel/' . $mapel->id_mapel);

        $response->assertOk()
            ->assertJsonFragment(['nama' => 'Matematika'])
            ->assertJsonPath('jenjang.nama', 'SD');
    }

    public function test_mengembalikan_404_jika_mapel_tidak_ditemukan(): void
    {
        $this->getJson('/mapel/999')->assertNotFound();
    }

    // ------------------------------------------------------------------ update

    public function test_admin_dapat_mengubah_nama_dan_informasi_mata_pelajaran(): void
    {
        $jenjang = $this->buatJenjang();
        $mapel   = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'id_jenjang' => $jenjang->id_jenjang]);

        $jenjang2 = $this->buatJenjang('SMP', 2);

        $response = $this->putJson('/mapel/' . $mapel->id_mapel, [
            'kode'       => 'MTK-SMP',
            'nama'       => 'Matematika SMP',
            'id_jenjang' => $jenjang2->id_jenjang,
        ]);

        $response->assertOk()
            ->assertJsonFragment(['nama' => 'Matematika SMP'])
            ->assertJsonPath('jenjang.nama', 'SMP');

        $this->assertDatabaseHas('mata_pelajaran', ['kode' => 'MTK-SMP', 'nama' => 'Matematika SMP']);
    }

    // ------------------------------------------------------------------ destroy

    public function test_admin_dapat_menghapus_mata_pelajaran_yang_tidak_digunakan(): void
    {
        $jenjang = $this->buatJenjang();
        $mapel   = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'id_jenjang' => $jenjang->id_jenjang]);

        $response = $this->deleteJson('/mapel/' . $mapel->id_mapel);

        $response->assertOk()
            ->assertJsonFragment(['message' => 'Mata pelajaran berhasil dihapus.']);

        $this->assertDatabaseMissing('mata_pelajaran', ['id_mapel' => $mapel->id_mapel]);
    }

    public function test_hapus_mapel_ditolak_jika_masih_ada_kelas_terkait(): void
    {
        $jenjang  = $this->buatJenjang();
        $mapel    = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'id_jenjang' => $jenjang->id_jenjang]);
        $pengajar = User::factory()->create();

        Kelas::create([
            'nama'         => 'Kelas A',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => $pengajar->id,
            'tahun_ajaran' => '2026/2027',
        ]);

        $response = $this->deleteJson('/mapel/' . $mapel->id_mapel);

        $response->assertUnprocessable()
            ->assertJsonFragment(['message' => 'Mata pelajaran tidak dapat dihapus karena masih memiliki kelas terkait.']);

        $this->assertDatabaseHas('mata_pelajaran', ['id_mapel' => $mapel->id_mapel]);
    }

    public function test_hapus_mapel_ditolak_jika_masih_ada_bab_terkait(): void
    {
        $jenjang = $this->buatJenjang();
        $mapel = MataPelajaran::create([
            'kode' => 'IPA',
            'nama' => 'Ilmu Pengetahuan Alam',
            'id_jenjang' => $jenjang->id_jenjang,
        ]);
        $bab = Bab::create([
            'id_mapel' => $mapel->id_mapel,
            'judul' => 'Bab ekosistem',
            'urutan' => 1,
        ]);

        $this->deleteJson('/mapel/'.$mapel->id_mapel)
            ->assertUnprocessable()
            ->assertJsonFragment([
                'message' => 'Mata pelajaran tidak dapat dihapus karena masih memiliki bab terkait.',
            ]);

        $this->assertDatabaseHas('mata_pelajaran', ['id_mapel' => $mapel->id_mapel]);
        $this->assertDatabaseHas('bab', ['id_bab' => $bab->id_bab, 'id_mapel' => $mapel->id_mapel]);
    }

    public function test_hapus_mapel_ditolak_jika_masih_ada_soal_terkait(): void
    {
        $jenjang = $this->buatJenjang();
        $mapel = MataPelajaran::create([
            'kode' => 'IPA',
            'nama' => 'Ilmu Pengetahuan Alam',
            'id_jenjang' => $jenjang->id_jenjang,
        ]);
        $soal = Soal::create([
            'id_mapel' => $mapel->id_mapel,
            'tipe' => 'uraian',
            'pernyataan' => 'Jelaskan hubungan antarmakhluk hidup.',
            'status' => 'aktif',
        ]);

        $this->deleteJson('/mapel/'.$mapel->id_mapel)
            ->assertUnprocessable()
            ->assertJsonFragment([
                'message' => 'Mata pelajaran tidak dapat dihapus karena masih memiliki soal terkait.',
            ]);

        $this->assertDatabaseHas('mata_pelajaran', ['id_mapel' => $mapel->id_mapel]);
        $this->assertDatabaseHas('soal', ['id_soal' => $soal->id_soal, 'id_mapel' => $mapel->id_mapel]);
    }

    public function test_siswa_tidak_dapat_mengelola_mata_pelajaran(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'siswa']))
            ->postJson('/mapel', [
                'kode' => 'IPA',
                'nama' => 'Ilmu Pengetahuan Alam',
                'id_jenjang' => 1,
            ])
            ->assertForbidden();
    }
}

