<?php

namespace Tests\Feature;

use App\Models\JenjangPendidikan;
use App\Models\MataPelajaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MataPelajaranEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_mapel_dapat_difilter_dengan_parameter_id_jenjang(): void
    {
        $sd = JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);
        $smp = JenjangPendidikan::create(['nama' => 'SMP', 'urutan' => 2]);

        MataPelajaran::create(['kode' => 'MTK-SD', 'nama' => 'Matematika SD', 'id_jenjang' => $sd->id_jenjang]);
        MataPelajaran::create(['kode' => 'IPA-SMP', 'nama' => 'IPA SMP', 'id_jenjang' => $smp->id_jenjang]);

        $response = $this->getJson('/mapel?id_jenjang=' . $sd->id_jenjang);

        $response->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['kode' => 'MTK-SD']);
    }

    public function test_daftar_mapel_dapat_difilter_dengan_parameter_jenjang(): void
    {
        $sd = JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);
        $smp = JenjangPendidikan::create(['nama' => 'SMP', 'urutan' => 2]);

        MataPelajaran::create(['kode' => 'MTK-SD', 'nama' => 'Matematika SD', 'id_jenjang' => $sd->id_jenjang]);
        MataPelajaran::create(['kode' => 'IPS-SMP', 'nama' => 'IPS SMP', 'id_jenjang' => $smp->id_jenjang]);

        $response = $this->getJson('/mapel?jenjang=' . $smp->id_jenjang);

        $response->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['kode' => 'IPS-SMP']);
    }

    public function test_daftar_mapel_diurutkan_berdasarkan_nama_secara_alfabetis(): void
    {
        $sd = JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);

        MataPelajaran::create(['kode' => 'ZAT', 'nama' => 'Zoologi', 'id_jenjang' => $sd->id_jenjang]);
        MataPelajaran::create(['kode' => 'ALG', 'nama' => 'Aljabar', 'id_jenjang' => $sd->id_jenjang]);

        $response = $this->getJson('/mapel');

        $response->assertOk()->assertJsonCount(2);
        $data = $response->json();
        $this->assertSame('Aljabar', $data[0]['nama']);
        $this->assertSame('Zoologi', $data[1]['nama']);
    }

    public function test_validasi_store_mapel_gagal_jika_kolom_wajib_kosong_atau_kode_terlalu_panjang(): void
    {
        $sd = JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);

        $this->postJson('/mapel', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kode', 'nama', 'id_jenjang']);

        $this->postJson('/mapel', [
            'kode'       => str_repeat('K', 51),
            'nama'       => 'Matematika',
            'id_jenjang' => $sd->id_jenjang,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kode']);
    }

    public function test_update_mapel_berhasil_mempertahankan_kode_milik_sendiri(): void
    {
        $sd = JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);
        $mapel = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'id_jenjang' => $sd->id_jenjang]);

        $response = $this->putJson('/mapel/' . $mapel->id_mapel, [
            'kode'       => 'MTK',
            'nama'       => 'Matematika Dasar',
            'id_jenjang' => $sd->id_jenjang,
        ]);

        $response->assertOk()
            ->assertJsonFragment(['kode' => 'MTK', 'nama' => 'Matematika Dasar']);
    }

    public function test_update_mapel_gagal_jika_kode_sudah_dipakai_mapel_lain(): void
    {
        $sd = JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);
        $mapel1 = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'id_jenjang' => $sd->id_jenjang]);
        $mapel2 = MataPelajaran::create(['kode' => 'IPA', 'nama' => 'IPA', 'id_jenjang' => $sd->id_jenjang]);

        $this->putJson('/mapel/' . $mapel2->id_mapel, [
            'kode'       => $mapel1->kode,
            'nama'       => 'IPA Terpadu',
            'id_jenjang' => $sd->id_jenjang,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kode']);
    }

    public function test_update_dan_hapus_mapel_mengembalikan_404_jika_tidak_ditemukan(): void
    {
        $sd = JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);

        $this->putJson('/mapel/999', [
            'kode'       => 'X',
            'nama'       => 'Tidak Ada',
            'id_jenjang' => $sd->id_jenjang,
        ])->assertNotFound();

        $this->deleteJson('/mapel/999')->assertNotFound();
    }
}
