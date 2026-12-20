<?php

namespace Tests\Feature;

use App\Models\JenjangPendidikan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkademikDashboardEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_rute_utama_juga_menampilkan_halaman_dashboard_akademik(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('akademik')
            ->assertSee('PBI-04 Jenjang Pendidikan')
            ->assertSee('PBI-05 Mata Pelajaran')
            ->assertSee('PBI-06 Kelas Pembelajaran');
    }

    public function test_halaman_akademik_menampilkan_pesan_kosong_saat_belum_ada_data(): void
    {
        $response = $this->get('/akademik');

        $response->assertOk()
            ->assertSee('Belum ada data jenjang pendidikan.')
            ->assertSee('Belum ada data mata pelajaran.')
            ->assertSee('Belum ada kelas pembelajaran.');
    }

    public function test_halaman_akademik_menampilkan_status_aktif_dan_nonaktif_kelas(): void
    {
        $pengajar = User::factory()->create(['name' => 'Pak Anton']);
        $jenjang = JenjangPendidikan::create([
            'nama'      => 'SMA',
            'deskripsi' => 'Kelas 10 sampai 12',
            'urutan'    => 3,
        ]);
        $mapel = MataPelajaran::create([
            'kode'       => 'FIS',
            'nama'       => 'Fisika SMA',
            'id_jenjang' => $jenjang->id_jenjang,
        ]);

        Kelas::create([
            'nama'         => 'Fisika 11A',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => $pengajar->id,
            'tahun_ajaran' => '2026-2027',
            'kuota'        => 25,
            'status_aktif' => true,
        ]);

        Kelas::create([
            'nama'         => 'Fisika 11B',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => $pengajar->id,
            'tahun_ajaran' => '2026-2027',
            'kuota'        => 25,
            'status_aktif' => false,
        ]);

        $response = $this->get('/akademik');

        $response->assertOk()
            ->assertSee('Fisika 11A')
            ->assertSee('Fisika 11B')
            ->assertSee('Aktif')
            ->assertSee('Nonaktif');
    }
}
