<?php

namespace Tests\Feature;

use App\Models\JenjangPendidikan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnggotaKelasTest extends TestCase
{
    use RefreshDatabase;

    private User $pengajar;
    private Kelas $kelas;
    private Siswa $siswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pengajar = User::factory()->create(['role' => 'pengajar']);
        $jenjang = JenjangPendidikan::create(['nama' => 'SMP', 'urutan' => 2]);
        $mapel = MataPelajaran::create([
            'kode' => 'MTK',
            'nama' => 'Matematika',
            'id_jenjang' => $jenjang->id_jenjang,
        ]);
        $this->kelas = Kelas::create([
            'nama' => 'Kelas A',
            'id_mapel' => $mapel->id_mapel,
            'id_pengajar' => $this->pengajar->id,
            'tahun_ajaran' => '2026/2027',
            'kuota' => 2,
            'status_aktif' => true,
        ]);
        $this->siswa = User::factory()->create(['role' => 'siswa'])->siswa;
        User::factory()->create(['role' => 'siswa']);
        User::factory()->create(['role' => 'siswa']);
        $this->actingAs($this->pengajar);
    }

    public function test_pengajar_dapat_menambahkan_siswa_ke_kelasnya(): void
    {
        $this->post(route('kelas.attach', $this->kelas->id_kelas), ['target' => $this->siswa->id_siswa])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('anggota_kelas', [
            'id_kelas' => $this->kelas->id_kelas,
            'id_siswa' => $this->siswa->id_siswa,
        ]);
    }

    public function test_penambahan_anggota_duplikat_ditolak(): void
    {
        $this->kelas->siswa()->attach($this->siswa->id_siswa);

        $this->post(route('kelas.attach', $this->kelas->id_kelas), ['target' => $this->siswa->id_siswa])
            ->assertRedirect()
            ->assertSessionHas('gagal', 'Siswa sudah menjadi anggota kelas ini.');
    }

    public function test_penambahan_ditolak_jika_kuota_kelas_penuh(): void
    {
        $this->kelas->siswa()->attach($this->siswa->id_siswa);
        $siswaLain = Siswa::query()->whereKeyNot($this->siswa->id_siswa)->firstOrFail();
        $siswaKetiga = Siswa::query()->whereNotIn('id_siswa', [$this->siswa->id_siswa, $siswaLain->id_siswa])->firstOrFail();
        $this->kelas->siswa()->attach($siswaLain->id_siswa);

        $this->post(route('kelas.attach', $this->kelas->id_kelas), ['target' => $siswaKetiga->id_siswa])
            ->assertRedirect()
            ->assertSessionHas('gagal', 'Kuota kelas sudah penuh.');
    }

    public function test_pengajar_dapat_mengeluarkan_anggota_dari_kelasnya(): void
    {
        $this->kelas->siswa()->attach($this->siswa->id_siswa);

        $this->delete(route('kelas.detach', $this->kelas->id_kelas), ['target' => $this->siswa->id_siswa])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertDatabaseMissing('anggota_kelas', [
            'id_kelas' => $this->kelas->id_kelas,
            'id_siswa' => $this->siswa->id_siswa,
        ]);
    }

    public function test_pengajar_tidak_dapat_mengelola_anggota_kelas_pengajar_lain(): void
    {
        $pengajarLain = User::factory()->create(['role' => 'pengajar']);
        $kelasLain = Kelas::create([
            'nama' => 'Kelas B',
            'id_mapel' => $this->kelas->id_mapel,
            'id_pengajar' => $pengajarLain->id,
            'tahun_ajaran' => '2026/2027',
            'kuota' => 2,
            'status_aktif' => true,
        ]);

        $this->post(route('kelas.attach', $kelasLain->id_kelas), ['target' => $this->siswa->id_siswa])
            ->assertForbidden();
    }

    public function test_admin_dapat_menambahkan_siswa_ke_kelas(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('kelas.attach', $this->kelas->id_kelas), ['target' => $this->siswa->id_siswa])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('anggota_kelas', [
            'id_kelas' => $this->kelas->id_kelas,
            'id_siswa' => $this->siswa->id_siswa,
        ]);
    }

    public function test_siswa_tidak_dapat_mengelola_anggota_kelas(): void
    {
        $siswaLogin = User::factory()->create(['role' => 'siswa']);

        $this->actingAs($siswaLogin)
            ->post(route('kelas.attach', $this->kelas->id_kelas), ['target' => $this->siswa->id_siswa])
            ->assertForbidden();
    }

    public function test_siswa_yang_bukan_anggota_tidak_dapat_dikeluarkan(): void
    {
        $this->delete(route('kelas.detach', $this->kelas->id_kelas), ['target' => $this->siswa->id_siswa])
            ->assertRedirect()
            ->assertSessionHas('gagal', 'Siswa bukan anggota kelas ini.');

        $this->assertDatabaseMissing('anggota_kelas', [
            'id_kelas' => $this->kelas->id_kelas,
            'id_siswa' => $this->siswa->id_siswa,
        ]);
    }

    public function test_penambahan_ditolak_jika_target_bukan_siswa_terdaftar(): void
    {
        $this->post(route('kelas.attach', $this->kelas->id_kelas), ['target' => 999999])
            ->assertRedirect()
            ->assertSessionHasErrors('target');

        $this->assertDatabaseCount('anggota_kelas', 0);
    }

    public function test_admin_dapat_mengeluarkan_siswa_dari_kelas(): void
    {
        $this->kelas->siswa()->attach($this->siswa->id_siswa);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->delete(route('kelas.detach', $this->kelas->id_kelas), ['target' => $this->siswa->id_siswa])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertDatabaseMissing('anggota_kelas', [
            'id_kelas' => $this->kelas->id_kelas,
            'id_siswa' => $this->siswa->id_siswa,
        ]);
    }

    public function test_pengajar_tidak_dapat_mengeluarkan_siswa_dari_kelas_pengajar_lain(): void
    {
        $pengajarLain = User::factory()->create(['role' => 'pengajar']);
        $kelasLain = Kelas::create([
            'nama' => 'Kelas C',
            'id_mapel' => $this->kelas->id_mapel,
            'id_pengajar' => $pengajarLain->id,
            'tahun_ajaran' => '2026/2027',
            'kuota' => 2,
            'status_aktif' => true,
        ]);
        $kelasLain->siswa()->attach($this->siswa->id_siswa);

        $this->delete(route('kelas.detach', $kelasLain->id_kelas), ['target' => $this->siswa->id_siswa])
            ->assertForbidden();

        $this->assertDatabaseHas('anggota_kelas', [
            'id_kelas' => $kelasLain->id_kelas,
            'id_siswa' => $this->siswa->id_siswa,
        ]);
    }

    public function test_anggota_berikutnya_ditolak_tepat_saat_kuota_tercapai(): void
    {
        $this->kelas->update(['kuota' => 1]);
        $siswaBerikutnya = Siswa::query()
            ->whereKeyNot($this->siswa->id_siswa)
            ->firstOrFail();

        $this->post(route('kelas.attach', $this->kelas->id_kelas), ['target' => $this->siswa->id_siswa])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->post(route('kelas.attach', $this->kelas->id_kelas), ['target' => $siswaBerikutnya->id_siswa])
            ->assertRedirect()
            ->assertSessionHas('gagal', 'Kuota kelas sudah penuh.');

        $this->assertDatabaseCount('anggota_kelas', 1);
        $this->assertDatabaseHas('anggota_kelas', [
            'id_kelas' => $this->kelas->id_kelas,
            'id_siswa' => $this->siswa->id_siswa,
        ]);
        $this->assertDatabaseMissing('anggota_kelas', [
            'id_kelas' => $this->kelas->id_kelas,
            'id_siswa' => $siswaBerikutnya->id_siswa,
        ]);
    }

    public function test_target_wajib_diisi_saat_menambahkan_anggota(): void
    {
        $this->post(route('kelas.attach', $this->kelas->id_kelas), [])
            ->assertRedirect()
            ->assertSessionHasErrors('target');

        $this->assertDatabaseCount('anggota_kelas', 0);
    }

    public function test_target_wajib_diisi_saat_mengeluarkan_anggota(): void
    {
        $this->delete(route('kelas.detach', $this->kelas->id_kelas), [])
            ->assertRedirect()
            ->assertSessionHasErrors('target');

        $this->assertDatabaseCount('anggota_kelas', 0);
    }
}
