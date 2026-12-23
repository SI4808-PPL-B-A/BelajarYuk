<?php

namespace Tests\Feature;

use App\Models\JenjangPendidikan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    private function buatPrasyarat(): array
    {
        $jenjang  = JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);
        $mapel    = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'id_jenjang' => $jenjang->id_jenjang]);
        $pengajar = User::factory()->create(['role' => 'pengajar']);

        return [$mapel, $pengajar];
    }

    private function buatKelas(MataPelajaran $mapel, User $pengajar, array $override = []): Kelas
    {
        return Kelas::create(array_merge([
            'nama'         => 'Kelas A',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => $pengajar->id,
            'tahun_ajaran' => '2026/2027',
            'kuota'        => 30,
            'status_aktif' => true,
        ], $override));
    }

    // ------------------------------------------------------------------ index

    public function test_dapat_melihat_daftar_kelas(): void
    {
        [$mapel, $pengajar] = $this->buatPrasyarat();
        $this->buatKelas($mapel, $pengajar, ['nama' => 'Kelas A']);
        $this->buatKelas($mapel, $pengajar, ['nama' => 'Kelas B']);

        $response = $this->getJson('/kelas');

        $response->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['nama' => 'Kelas A'])
            ->assertJsonFragment(['nama' => 'Kelas B']);
    }

    // ------------------------------------------------------------------ store

    public function test_pengajar_dapat_membuat_kelas_baru(): void
    {
        [$mapel, $pengajar] = $this->buatPrasyarat();

        $payload = [
            'nama'         => 'Kelas Pagi',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => $pengajar->id,
            'tahun_ajaran' => '2026/2027',
            'kuota'        => 25,
            'status_aktif' => true,
        ];

        $response = $this->postJson('/kelas', $payload);

        $response->assertCreated()
            ->assertJsonFragment(['nama' => 'Kelas Pagi'])
            ->assertJsonPath('status_aktif', true);

        $this->assertDatabaseHas('kelas', ['nama' => 'Kelas Pagi']);
    }

    public function test_validasi_gagal_jika_mapel_tidak_ada(): void
    {
        [, $pengajar] = $this->buatPrasyarat();

        $response = $this->postJson('/kelas', [
            'nama'         => 'Kelas A',
            'id_mapel'     => 999,
            'id_pengajar'  => $pengajar->id,
            'tahun_ajaran' => '2026/2027',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['id_mapel']);
    }

    public function test_validasi_gagal_jika_pengajar_tidak_ada(): void
    {
        [$mapel] = $this->buatPrasyarat();

        $response = $this->postJson('/kelas', [
            'nama'         => 'Kelas A',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => 999,
            'tahun_ajaran' => '2026/2027',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['id_pengajar']);
    }

    // ------------------------------------------------------------------ show

    public function test_dapat_melihat_detail_satu_kelas(): void
    {
        [$mapel, $pengajar] = $this->buatPrasyarat();
        $kelas = $this->buatKelas($mapel, $pengajar);

        $response = $this->getJson('/kelas/' . $kelas->id_kelas);

        $response->assertOk()
            ->assertJsonFragment(['nama' => 'Kelas A'])
            ->assertJsonPath('mata_pelajaran.nama', 'Matematika');
    }

    public function test_mengembalikan_404_jika_kelas_tidak_ditemukan(): void
    {
        $this->getJson('/kelas/999')->assertNotFound();
    }

    // ------------------------------------------------------------------ update

    public function test_pengajar_dapat_mengubah_informasi_kelas(): void
    {
        [$mapel, $pengajar] = $this->buatPrasyarat();
        $kelas = $this->buatKelas($mapel, $pengajar);

        $response = $this->putJson('/kelas/' . $kelas->id_kelas, [
            'nama'         => 'Kelas A (diperbarui)',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => $pengajar->id,
            'tahun_ajaran' => '2026/2027',
            'kuota'        => 35,
            'status_aktif' => true,
        ]);

        $response->assertOk()
            ->assertJsonFragment(['nama' => 'Kelas A (diperbarui)'])
            ->assertJsonPath('kuota', 35);

        $this->assertDatabaseHas('kelas', ['nama' => 'Kelas A (diperbarui)', 'kuota' => 35]);
    }

    // ------------------------------------------------------------------ destroy (nonaktifkan)

    public function test_kelas_aktif_dinonaktifkan_saat_dihapus(): void
    {
        [$mapel, $pengajar] = $this->buatPrasyarat();
        $kelas = $this->buatKelas($mapel, $pengajar, ['status_aktif' => true]);

        $response = $this->deleteJson('/kelas/' . $kelas->id_kelas);

        $response->assertOk()
            ->assertJsonFragment(['message' => 'Kelas berhasil dinonaktifkan.']);

        $this->assertDatabaseHas('kelas', ['id_kelas' => $kelas->id_kelas, 'status_aktif' => false]);
    }

    public function test_kelas_nonaktif_dihapus_permanen(): void
    {
        [$mapel, $pengajar] = $this->buatPrasyarat();
        $kelas = $this->buatKelas($mapel, $pengajar, ['status_aktif' => false]);

        $response = $this->deleteJson('/kelas/' . $kelas->id_kelas);

        $response->assertOk()
            ->assertJsonFragment(['message' => 'Kelas berhasil dihapus.']);

        $this->assertDatabaseMissing('kelas', ['id_kelas' => $kelas->id_kelas]);
    }

    public function test_pengajar_hanya_melihat_kelas_miliknya(): void
    {
        [$mapel, $pengajar] = $this->buatPrasyarat();
        $pengajarLain = User::factory()->create(['role' => 'pengajar']);
        $kelasSaya = $this->buatKelas($mapel, $pengajar, ['nama' => 'Kelas Saya']);
        $this->buatKelas($mapel, $pengajarLain, ['nama' => 'Kelas Orang Lain']);

        $this->actingAs($pengajar)
            ->getJson('/kelas')
            ->assertOk()
            ->assertJsonFragment(['nama' => $kelasSaya->nama])
            ->assertJsonMissing(['nama' => 'Kelas Orang Lain']);
    }

    public function test_pengajar_tidak_dapat_mengubah_kelas_milik_pengajar_lain(): void
    {
        [$mapel, $pengajar] = $this->buatPrasyarat();
        $pengajarLain = User::factory()->create(['role' => 'pengajar']);
        $kelas = $this->buatKelas($mapel, $pengajarLain);

        $this->actingAs($pengajar)
            ->putJson('/kelas/'.$kelas->id_kelas, [
                'nama' => 'Diambil alih',
                'id_mapel' => $mapel->id_mapel,
                'id_pengajar' => $pengajar->id,
                'tahun_ajaran' => '2026/2027',
                'kuota' => 30,
                'status_aktif' => true,
            ])
            ->assertForbidden();
    }

    public function test_siswa_dapat_melihat_detail_kelas(): void
    {
        [$mapel, $pengajar] = $this->buatPrasyarat();
        $kelas = $this->buatKelas($mapel, $pengajar);

        $this->actingAs(User::factory()->create(['role' => 'siswa']))
            ->getJson('/kelas/'.$kelas->id_kelas)
            ->assertOk()
            ->assertJsonFragment(['nama' => $kelas->nama]);
    }
}

