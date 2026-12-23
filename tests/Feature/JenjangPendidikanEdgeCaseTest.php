<?php

namespace Tests\Feature;

use App\Models\JenjangPendidikan;
use App\Models\MataPelajaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JenjangPendidikanEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_jenjang_diurutkan_berdasarkan_urutan_dan_memuat_jumlah_mapel(): void
    {
        $sma = JenjangPendidikan::create(['nama' => 'SMA', 'urutan' => 3]);
        $sd = JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);
        $smp = JenjangPendidikan::create(['nama' => 'SMP', 'urutan' => 2]);

        MataPelajaran::create(['kode' => 'MTK-SD', 'nama' => 'Matematika SD', 'id_jenjang' => $sd->id_jenjang]);
        MataPelajaran::create(['kode' => 'IPA-SD', 'nama' => 'IPA SD', 'id_jenjang' => $sd->id_jenjang]);
        MataPelajaran::create(['kode' => 'FIS-SMA', 'nama' => 'Fisika SMA', 'id_jenjang' => $sma->id_jenjang]);

        $response = $this->getJson('/jenjang');

        $response->assertOk()->assertJsonCount(3);

        $data = $response->json();
        $this->assertSame('SD', $data[0]['nama']);
        $this->assertSame(2, $data[0]['mata_pelajaran_count']);
        $this->assertSame('SMP', $data[1]['nama']);
        $this->assertSame(0, $data[1]['mata_pelajaran_count']);
        $this->assertSame('SMA', $data[2]['nama']);
        $this->assertSame(1, $data[2]['mata_pelajaran_count']);
    }

    public function test_dapat_menambahkan_jenjang_tanpa_deskripsi(): void
    {
        $response = $this->postJson('/jenjang', [
            'nama'   => 'PAUD',
            'urutan' => 1,
        ]);

        $response->assertCreated()
            ->assertJsonFragment(['nama' => 'PAUD', 'urutan' => 1]);

        $this->assertDatabaseHas('jenjang_pendidikan', [
            'nama'      => 'PAUD',
            'deskripsi' => null,
            'urutan'    => 1,
        ]);
    }

    public function test_validasi_gagal_jika_urutan_kurang_dari_satu(): void
    {
        $this->postJson('/jenjang', ['nama' => 'SD', 'urutan' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['urutan']);

        $this->postJson('/jenjang', ['nama' => 'SD', 'urutan' => -5])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['urutan']);
    }

    public function test_validasi_gagal_jika_urutan_bukan_bilangan_bulat(): void
    {
        $this->postJson('/jenjang', ['nama' => 'SD', 'urutan' => 'pertama'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['urutan']);
    }

    public function test_validasi_gagal_jika_nama_melebihi_255_karakter(): void
    {
        $this->postJson('/jenjang', [
            'nama'   => str_repeat('A', 256),
            'urutan' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama']);
    }

    public function test_update_jenjang_mengembalikan_404_jika_tidak_ditemukan(): void
    {
        $this->putJson('/jenjang/999', [
            'nama'   => 'Tidak Ada',
            'urutan' => 1,
        ])->assertNotFound();
    }

    public function test_update_jenjang_gagal_jika_payload_tidak_valid(): void
    {
        $jenjang = JenjangPendidikan::create(['nama' => 'SD', 'urutan' => 1]);

        $this->putJson('/jenjang/' . $jenjang->id_jenjang, [
            'nama'   => '',
            'urutan' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama', 'urutan']);
    }

    public function test_hapus_jenjang_mengembalikan_404_jika_tidak_ditemukan(): void
    {
        $this->deleteJson('/jenjang/999')->assertNotFound();
    }
}
