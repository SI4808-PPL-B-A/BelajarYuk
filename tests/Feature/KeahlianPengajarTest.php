<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Pengguna;
use App\Models\Pengajar;
use App\Models\KeahlianPengajar;
use App\Models\JenjangPendidikan;
use App\Models\MataPelajaran;
use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KeahlianPengajarTest extends TestCase
{
    use RefreshDatabase;

    private function loginAdmin(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin);
    }

    private function buatKeahlian(array $override = []): KeahlianPengajar
    {
        return KeahlianPengajar::create(array_merge([
            'kode' => 'MTK',
            'nama_bidang' => 'Matematika',
            'deskripsi' => 'Keahlian bidang matematika',
        ], $override));
    }

    private function buatPengajar(): Pengajar
    {
        $pengguna = Pengguna::create([
            'nama' => 'Pengajar Testing',
            'email' => fake()->unique()->safeEmail(),
            'kata_sandi' => Hash::make('password'),
            'peran' => 'pengajar',
        ]);

        return Pengajar::create([
            'id_pengguna' => $pengguna->id_pengguna,
            'nidn' => fake()->unique()->numerify('##########'),
            'biografi' => 'Pengajar untuk pengujian',
            'pendidikan_terakhir' => 'S1',
        ]);
    }

    private function buatKelasAktif(Pengajar $pengajar): Kelas
    {
        $jenjang = JenjangPendidikan::create([
            'nama' => 'SMA',
            'urutan' => 3,
        ]);

        $mapel = MataPelajaran::create([
            'kode' => 'MTK',
            'nama' => 'Matematika',
            'id_jenjang' => $jenjang->id_jenjang,
        ]);

        return Kelas::create([
            'nama' => 'Kelas Testing',
            'id_mapel' => $mapel->id_mapel,
            'id_pengajar' => $pengajar->id_pengajar,
            'tahun_ajaran' => '2026/2027',
            'kuota' => 30,
            'status_aktif' => true,
        ]);
    }

    private function buatBimbinganAktif(
        Pengajar $pengajar,
        string $status = 'disetujui'
    ): void {
        $jenjang = JenjangPendidikan::create([
            'nama' => 'SMA',
            'urutan' => 3,
        ]);

        $pengguna = Pengguna::create([
            'nama' => 'Siswa Testing',
            'email' => fake()->unique()->safeEmail(),
            'kata_sandi' => Hash::make('password'),
            'peran' => 'siswa',
        ]);

        $siswa = Siswa::create([
            'id_pengguna' => $pengguna->id_pengguna,
            'nis' => fake()->unique()->numerify('##########'),
            'id_jenjang' => $jenjang->id_jenjang,
            'tanggal_lahir' => '2008-01-01',
            'alamat' => 'Alamat Testing',
        ]);

        DB::table('permintaan_bimbingan')->insert([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Bimbingan Matematika',
            'slot_waktu' => now()->addDay(),
            'status' => $status,
            'catatan_pengajar' => null,
        ]);
    }

    // AC-01: Menambahkan keahlian

    public function test_admin_dapat_menambahkan_keahlian(): void
    {
        $this->loginAdmin();

        $response = $this->post(route('admin.keahlian.store'), [
            'kode' => 'MTK',
            'nama_bidang' => 'Matematika',
            'deskripsi' => 'Keahlian matematika',
        ]);

        $response->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('keahlian_pengajar', [
            'kode' => 'MTK',
            'nama_bidang' => 'Matematika',
        ]);
    }

    public function test_kode_keahlian_tidak_boleh_duplikat(): void
    {
        $this->loginAdmin();
        $this->buatKeahlian();

        $response = $this->post(route('admin.keahlian.store'), [
            'kode' => 'MTK',
            'nama_bidang' => 'Matematika Lanjutan',
        ]);

        $response->assertSessionHasErrors('kode');

        $this->assertDatabaseCount('keahlian_pengajar', 1);
    }

    public function test_nama_dan_kode_keahlian_wajib_diisi(): void
    {
        $this->loginAdmin();

        $response = $this->post(
            route('admin.keahlian.store'),
            []
        );

        $response->assertSessionHasErrors([
            'kode',
            'nama_bidang',
        ]);
    }

    // AC-02: Menautkan beberapa keahlian

    public function test_admin_dapat_menautkan_beberapa_keahlian(): void
    {
        $this->loginAdmin();

        $pengajar = $this->buatPengajar();
        $keahlian1 = $this->buatKeahlian();

        $keahlian2 = $this->buatKeahlian([
            'kode' => 'FIS',
            'nama_bidang' => 'Fisika',
        ]);

        $response = $this->post(
            route('admin.keahlian.attach', $pengajar),
            [
                'id_keahlian' => [
                    $keahlian1->id_keahlian,
                    $keahlian2->id_keahlian,
                ],
            ]
        );

        $response->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pengajar_keahlian', [
            'id_pengajar' => $pengajar->id_pengajar,
            'id_keahlian' => $keahlian1->id_keahlian,
        ]);

        $this->assertDatabaseHas('pengajar_keahlian', [
            'id_pengajar' => $pengajar->id_pengajar,
            'id_keahlian' => $keahlian2->id_keahlian,
        ]);
    }

    // AC-03: Daftar, jumlah pengajar, dan filter

    public function test_admin_dapat_melihat_daftar_keahlian(): void
    {
        $this->loginAdmin();
        $this->buatKeahlian();

        $response = $this->get(route('admin.keahlian.index'));

        $response->assertOk()
            ->assertSee('Matematika');
    }

    public function test_daftar_keahlian_menampilkan_jumlah_pengajar(): void
    {
        $this->loginAdmin();

        $keahlian = $this->buatKeahlian();
        $pengajar = $this->buatPengajar();

        $pengajar->keahlian()->attach($keahlian->id_keahlian);

        $response = $this->get(route('admin.keahlian.index'));

        $response->assertOk()
            ->assertViewHas('data', function ($data) use ($keahlian) {
                return (int) $data
                    ->firstWhere('id_keahlian', $keahlian->id_keahlian)
                    ->pengajar_count === 1;
            });
    }

    public function test_admin_dapat_memfilter_pengajar_berdasarkan_keahlian(): void
    {
        $this->loginAdmin();

        $keahlian = $this->buatKeahlian();
        $pengajar1 = $this->buatPengajar();
        $pengajar2 = $this->buatPengajar();

        $pengajar1->keahlian()->attach($keahlian->id_keahlian);

        $response = $this->get(route('admin.keahlian.index', [
            'keahlian' => $keahlian->id_keahlian,
        ]));

        $response->assertOk()
            ->assertViewHas('pengajar', function ($data) use ($pengajar1, $pengajar2) {
                return $data->contains('id_pengajar', $pengajar1->id_pengajar)
                    && !$data->contains('id_pengajar', $pengajar2->id_pengajar);
            });
    }

    // AC-04: Mengubah dan melepas keahlian

    public function test_admin_dapat_mengubah_keahlian(): void
    {
        $this->loginAdmin();

        $keahlian = $this->buatKeahlian();

        $response = $this->patch(
            route('admin.keahlian.update', $keahlian),
            [
                'nama_bidang' => 'Matematika Lanjutan',
                'deskripsi' => 'Deskripsi terbaru',
            ]
        );

        $response->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('keahlian_pengajar', [
            'id_keahlian' => $keahlian->id_keahlian,
            'nama_bidang' => 'Matematika Lanjutan',
            'deskripsi' => 'Deskripsi terbaru',
        ]);
    }

    public function test_admin_dapat_mengubah_kode_keahlian(): void
    {
        $this->loginAdmin();

        $keahlian = $this->buatKeahlian();
        $pengajar = $this->buatPengajar();

        $pengajar->keahlian()->attach($keahlian->id_keahlian);

        $response = $this->patch(
            route('admin.keahlian.update', $keahlian),
            [
                'kode' => 'MTK-01',
                'nama_bidang' => $keahlian->nama_bidang,
                'deskripsi' => $keahlian->deskripsi,
            ]
        );

        $response->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('keahlian_pengajar', [
            'id_keahlian' => $keahlian->id_keahlian,
            'kode' => 'MTK-01',
            'nama_bidang' => 'Matematika',
            'deskripsi' => 'Keahlian bidang matematika',
        ]);

        $this->assertDatabaseMissing('keahlian_pengajar', [
            'id_keahlian' => $keahlian->id_keahlian,
            'kode' => 'MTK',
        ]);

        $this->assertDatabaseHas('pengajar_keahlian', [
            'id_pengajar' => $pengajar->id_pengajar,
            'id_keahlian' => $keahlian->id_keahlian,
        ]);
    }

    public function test_admin_tidak_dapat_mengubah_kode_keahlian_menjadi_duplikat(): void
    {
        $this->loginAdmin();

        $keahlian1 = $this->buatKeahlian();

        $keahlian2 = $this->buatKeahlian([
            'kode' => 'FIS',
            'nama_bidang' => 'Fisika',
        ]);

        $response = $this->patch(
            route('admin.keahlian.update', $keahlian1),
            [
                'kode' => 'FIS',
                'nama_bidang' => $keahlian1->nama_bidang,
                'deskripsi' => $keahlian1->deskripsi,
            ]
        );

        $response->assertSessionHasErrors('kode');

        $this->assertDatabaseHas('keahlian_pengajar', [
            'id_keahlian' => $keahlian1->id_keahlian,
            'kode' => 'MTK',
        ]);

        $this->assertDatabaseHas('keahlian_pengajar', [
            'id_keahlian' => $keahlian2->id_keahlian,
            'kode' => 'FIS',
        ]);

        $this->assertDatabaseCount('keahlian_pengajar', 2);
    }

    public function test_admin_dapat_melepas_tautan_keahlian(): void
    {
        $this->loginAdmin();

        $keahlian = $this->buatKeahlian();
        $pengajar = $this->buatPengajar();

        $pengajar->keahlian()->attach($keahlian->id_keahlian);

        $response = $this->patch(route('admin.keahlian.detach', [
            'pengajar' => $pengajar,
            'keahlian' => $keahlian,
        ]));

        $response->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('pengajar_keahlian', [
            'id_pengajar' => $pengajar->id_pengajar,
            'id_keahlian' => $keahlian->id_keahlian,
        ]);
    }

    // AC-05: Menghapus keahlian

    public function test_admin_dapat_menghapus_keahlian_yang_tidak_digunakan(): void
    {
        $this->loginAdmin();

        $keahlian = $this->buatKeahlian();

        $response = $this->delete(
            route('admin.keahlian.destroy', $keahlian)
        );

        $response->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('keahlian_pengajar', [
            'id_keahlian' => $keahlian->id_keahlian,
        ]);
    }

    public function test_keahlian_tidak_dapat_dihapus_jika_ada_kelas_aktif(): void
    {
        $this->loginAdmin();

        $keahlian = $this->buatKeahlian();
        $pengajar = $this->buatPengajar();

        $pengajar->keahlian()->attach($keahlian->id_keahlian);

        $this->buatKelasAktif($pengajar);

        $response = $this->delete(
            route('admin.keahlian.destroy', $keahlian)
        );

        $response->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('keahlian_pengajar', [
            'id_keahlian' => $keahlian->id_keahlian,
        ]);
    }

    public function test_keahlian_tidak_dapat_dilepas_jika_ada_kelas_aktif(): void
    {
        $this->loginAdmin();

        $keahlian = $this->buatKeahlian();
        $pengajar = $this->buatPengajar();

        $pengajar->keahlian()->attach($keahlian->id_keahlian);

        $this->buatKelasAktif($pengajar);

        $response = $this->patch(route('admin.keahlian.detach', [
            'pengajar' => $pengajar,
            'keahlian' => $keahlian,
        ]));

        $response->assertSessionHasErrors('detach');

        $this->assertDatabaseHas('pengajar_keahlian', [
            'id_pengajar' => $pengajar->id_pengajar,
            'id_keahlian' => $keahlian->id_keahlian,
        ]);
    }

    // AC-05: Validasi dependensi bimbingan aktif

    public function test_keahlian_tidak_dapat_dihapus_jika_ada_bimbingan_aktif(): void
    {
        $this->loginAdmin();

        $keahlian = $this->buatKeahlian();
        $pengajar = $this->buatPengajar();

        $pengajar->keahlian()->attach(
            $keahlian->id_keahlian
        );

        $this->buatBimbinganAktif(
            $pengajar,
            'disetujui'
        );

        $response = $this->delete(
            route('admin.keahlian.destroy', $keahlian)
        );

        $response->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('keahlian_pengajar', [
            'id_keahlian' => $keahlian->id_keahlian,
        ]);

        $this->assertDatabaseHas('pengajar_keahlian', [
            'id_pengajar' => $pengajar->id_pengajar,
            'id_keahlian' => $keahlian->id_keahlian,
        ]);
    }

    public function test_keahlian_tidak_dapat_dilepas_jika_ada_bimbingan_aktif(): void
    {
        $this->loginAdmin();

        $keahlian = $this->buatKeahlian();
        $pengajar = $this->buatPengajar();

        $pengajar->keahlian()->attach(
            $keahlian->id_keahlian
        );

        $this->buatBimbinganAktif(
            $pengajar,
            'menunggu'
        );

        $response = $this->patch(
            route('admin.keahlian.detach', [
                'pengajar' => $pengajar->id_pengajar,
                'keahlian' => $keahlian->id_keahlian,
            ])
        );

        $response->assertSessionHasErrors('detach');

        $this->assertDatabaseHas('pengajar_keahlian', [
            'id_pengajar' => $pengajar->id_pengajar,
            'id_keahlian' => $keahlian->id_keahlian,
        ]);
    }

    // Pengujian hak akses

    public function test_pengguna_belum_login_tidak_dapat_mengakses_keahlian(): void
    {
        $response = $this->get(route('admin.keahlian.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_siswa_tidak_dapat_mengakses_manajemen_keahlian(): void
    {
        $siswa = User::factory()->create([
            'role' => 'siswa',
        ]);

        $this->actingAs($siswa);

        $response = $this->get(route('admin.keahlian.index'));

        $response->assertForbidden();
    }

    public function test_pengajar_tidak_dapat_mengakses_manajemen_keahlian(): void
    {
        $pengajar = User::factory()->create([
            'role' => 'pengajar',
        ]);

        $this->actingAs($pengajar);

        $response = $this->get(route('admin.keahlian.index'));

        $response->assertForbidden();
    }

    // BA-12 - REGRESSION: PATCH kosong tidak boleh dianggap berhasil.
    public function test_update_keahlian_tanpa_data_ditolak(): void
    {
        $this->loginAdmin();

        $keahlian = $this->buatKeahlian();
        $dataAwal = $keahlian->getAttributes();

        $response = $this->patch(
            route('admin.keahlian.update', $keahlian),
            []
        );

        $response->assertSessionHasErrors('data');

        $keahlian->refresh();

        $this->assertEquals(
            $dataAwal,
            $keahlian->getAttributes()
        );
    }
}
