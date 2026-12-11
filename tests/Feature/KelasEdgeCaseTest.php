<?php

namespace Tests\Feature;

use App\Models\JenjangPendidikan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelasEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    private function buatPrasyarat(): array
    {
        $jenjang = JenjangPendidikan::create(['nama' => 'SMP', 'urutan' => 2]);
        $mapel = MataPelajaran::create([
            'kode'       => 'MTK-SMP',
            'nama'       => 'Matematika SMP',
            'id_jenjang' => $jenjang->id_jenjang,
        ]);
        $pengajar = User::factory()->create(['name' => 'Ibu Rina']);

        return [$jenjang, $mapel, $pengajar];
    }

    public function test_toggle_status_mengubah_kelas_aktif_menjadi_nonaktif_dan_sebaliknya(): void
    {
        [, $mapel, $pengajar] = $this->buatPrasyarat();
        $kelas = Kelas::create([
            'nama'         => 'Matematika 8A',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => $pengajar->id,
            'tahun_ajaran' => '2026-2027',
            'kuota'        => 30,
            'status_aktif' => true,
        ]);

        $nonaktifkan = $this->patchJson('/kelas/' . $kelas->id_kelas . '/status');
        $nonaktifkan->assertOk()
            ->assertJsonFragment(['message' => 'Kelas berhasil dinonaktifkan.'])
            ->assertJsonPath('data.status_aktif', false);

        $this->assertDatabaseHas('kelas', [
            'id_kelas'     => $kelas->id_kelas,
            'status_aktif' => false,
        ]);

        $aktifkan = $this->patchJson('/kelas/' . $kelas->id_kelas . '/status');
        $aktifkan->assertOk()
            ->assertJsonFragment(['message' => 'Kelas berhasil diaktifkan.'])
            ->assertJsonPath('data.status_aktif', true);

        $this->assertDatabaseHas('kelas', [
            'id_kelas'     => $kelas->id_kelas,
            'status_aktif' => true,
        ]);
    }

    public function test_toggle_status_mengembalikan_404_jika_kelas_tidak_ditemukan(): void
    {
        $this->patchJson('/kelas/999/status')->assertNotFound();
    }

    public function test_daftar_kelas_memuat_relasi_mapel_jenjang_dan_pengajar_secara_terurut(): void
    {
        [, $mapel, $pengajar] = $this->buatPrasyarat();

        Kelas::create([
            'nama'         => 'Kelas Z',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => $pengajar->id,
            'tahun_ajaran' => '2026-2027',
            'status_aktif' => true,
        ]);
        Kelas::create([
            'nama'         => 'Kelas A',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => $pengajar->id,
            'tahun_ajaran' => '2026-2027',
            'status_aktif' => true,
        ]);

        $response = $this->getJson('/kelas');

        $response->assertOk()->assertJsonCount(2);
        $data = $response->json();
        $this->assertSame('Kelas A', $data[0]['nama']);
        $this->assertSame('SMP', $data[0]['mata_pelajaran']['jenjang']['nama']);
        $this->assertSame('Ibu Rina', $data[0]['pengajar']['name']);
        $this->assertSame('Kelas Z', $data[1]['nama']);
    }

    public function test_dapat_membuat_kelas_dengan_kuota_null(): void
    {
        [, $mapel, $pengajar] = $this->buatPrasyarat();

        $response = $this->postJson('/kelas', [
            'nama'         => 'Kelas Tanpa Batas',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => $pengajar->id,
            'tahun_ajaran' => '2026-2027',
            'kuota'        => null,
            'status_aktif' => true,
        ]);

        $response->assertCreated()
            ->assertJsonPath('kuota', null)
            ->assertJsonPath('status_aktif', true);
    }

    public function test_validasi_store_kelas_gagal_jika_data_tidak_lengkap_atau_kuota_nol(): void
    {
        [, $mapel, $pengajar] = $this->buatPrasyarat();

        $this->postJson('/kelas', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama', 'id_mapel', 'id_pengajar', 'tahun_ajaran']);

        $this->postJson('/kelas', [
            'nama'         => 'Kelas Uji',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => $pengajar->id,
            'tahun_ajaran' => str_repeat('2', 21),
            'kuota'        => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tahun_ajaran', 'kuota']);
    }

    public function test_update_dan_hapus_kelas_mengembalikan_404_jika_tidak_ditemukan(): void
    {
        [, $mapel, $pengajar] = $this->buatPrasyarat();

        $this->putJson('/kelas/999', [
            'nama'         => 'Kelas Tidak Ada',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => $pengajar->id,
            'tahun_ajaran' => '2026-2027',
        ])->assertNotFound();

        $this->deleteJson('/kelas/999')->assertNotFound();
    }
}
