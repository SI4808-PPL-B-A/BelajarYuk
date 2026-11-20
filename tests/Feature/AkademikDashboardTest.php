<?php

namespace Tests\Feature;

use App\Models\JenjangPendidikan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkademikDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_akademik_menampilkan_seluruh_pbi_data_induk(): void
    {
        $user = User::factory()->create(['name' => 'Pak Budi']);

        $jenjang = JenjangPendidikan::create([
            'nama'      => 'SMP',
            'deskripsi' => 'Kelas 7 sampai 9',
            'urutan'    => 1,
        ]);

        $mapel = MataPelajaran::create([
            'kode'       => 'MTK',
            'nama'       => 'Matematika SMP',
            'id_jenjang' => $jenjang->id_jenjang,
        ]);

        Kelas::create([
            'nama'         => 'Matematika SMP 8A',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => $user->id,
            'tahun_ajaran' => '2026-2027',
            'kuota'        => 30,
            'status_aktif' => true,
        ]);

        $response = $this->get('/akademik');

        $response->assertOk()
            ->assertSee('BelajarYuk')
            ->assertSee('PBI-04 Jenjang Pendidikan')
            ->assertSee('+ Tambah Jenjang')
            ->assertSee('PBI-05 Mata Pelajaran')
            ->assertSee('+ Tambah Mapel')
            ->assertSee('PBI-06 Kelas Pembelajaran')
            ->assertSee('+ Buat Kelas')
            ->assertSee('Matematika SMP 8A')
            ->assertSee('Pak Budi');
    }
}
