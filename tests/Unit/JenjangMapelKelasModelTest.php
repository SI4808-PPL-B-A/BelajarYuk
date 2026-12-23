<?php

namespace Tests\Unit;

use App\Models\JenjangPendidikan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JenjangMapelKelasModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_konfigurasi_tabel_dan_primary_key_model_akademik(): void
    {
        $jenjang = new JenjangPendidikan();
        $mapel = new MataPelajaran();
        $kelas = new Kelas();

        $this->assertSame('jenjang_pendidikan', $jenjang->getTable());
        $this->assertSame('id_jenjang', $jenjang->getKeyName());
        $this->assertSame(['nama', 'deskripsi', 'urutan'], $jenjang->getFillable());

        $this->assertSame('mata_pelajaran', $mapel->getTable());
        $this->assertSame('id_mapel', $mapel->getKeyName());
        $this->assertSame(['kode', 'nama', 'id_jenjang'], $mapel->getFillable());

        $this->assertSame('kelas', $kelas->getTable());
        $this->assertSame('id_kelas', $kelas->getKeyName());
        $this->assertSame(
            ['nama', 'id_mapel', 'id_pengajar', 'tahun_ajaran', 'kuota', 'status_aktif'],
            $kelas->getFillable()
        );
    }

    public function test_factory_jenjang_mapel_dan_kelas_berfungsi(): void
    {
        $kelas = Kelas::factory()->create();

        $this->assertInstanceOf(MataPelajaran::class, $kelas->mataPelajaran);
        $this->assertInstanceOf(JenjangPendidikan::class, $kelas->mataPelajaran->jenjang);
        $this->assertInstanceOf(User::class, $kelas->pengajar);
        $this->assertTrue($kelas->status_aktif);
        $this->assertIsInt($kelas->kuota);
    }

    public function test_factory_kelas_state_nonaktif_menghasilkan_status_false(): void
    {
        $kelas = Kelas::factory()->nonaktif()->create();

        $this->assertFalse($kelas->status_aktif);
        $this->assertIsBool($kelas->status_aktif);
    }

    public function test_relasi_jenjang_memiliki_banyak_mata_pelajaran(): void
    {
        $jenjang = JenjangPendidikan::factory()->create(['nama' => 'SMP', 'urutan' => 2]);

        MataPelajaran::factory()->create(['kode' => 'MTK-SMP', 'id_jenjang' => $jenjang->id_jenjang]);
        MataPelajaran::factory()->create(['kode' => 'IPA-SMP', 'id_jenjang' => $jenjang->id_jenjang]);

        $jenjang->refresh();

        $this->assertCount(2, $jenjang->mataPelajaran);
    }

    public function test_relasi_mata_pelajaran_memiliki_banyak_kelas(): void
    {
        $mapel = MataPelajaran::factory()->create();
        $pengajar = User::factory()->create();

        Kelas::factory()->create([
            'id_mapel'    => $mapel->id_mapel,
            'id_pengajar' => $pengajar->id,
        ]);
        Kelas::factory()->create([
            'id_mapel'    => $mapel->id_mapel,
            'id_pengajar' => $pengajar->id,
        ]);

        $mapel->refresh();

        $this->assertCount(2, $mapel->kelas);
    }
}
