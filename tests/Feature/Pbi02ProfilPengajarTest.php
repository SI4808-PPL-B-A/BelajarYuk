<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Pengajar;
use App\Models\Pengguna;
use App\Models\Kelas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi02ProfilPengajarTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Testing',
            'email' => 'admin.testing@example.com',
            'role' => 'admin',
        ]);

        $this->actingAs($this->admin);
    }

    protected function dataPengajar(): array
    {
        return [
            'nama' => 'Andini Putri',
            'email' => 'andini.testing@example.com',
            'nidn' => '199805120099',
            'biografi' => 'Pengajar bidang matematika.',
            'pendidikan_terakhir' => 'S1 Pendidikan Matematika',
        ];
    }

    protected function buatPengajar(): Pengajar
    {
        $data = $this->dataPengajar();

        $this->post('/pengajar', $data)
            ->assertSessionHasNoErrors();

        return Pengajar::where('nidn', $data['nidn'])
            ->firstOrFail();
    }

    // POST - Menambahkan profil pengajar
    public function test_admin_dapat_menambahkan_pengajar(): void
    {
        $data = $this->dataPengajar();

        $response = $this->post('/pengajar', $data);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('sukses');

        $this->assertDatabaseHas('pengajar', [
            'nidn' => $data['nidn'],
            'biografi' => $data['biografi'],
            'pendidikan_terakhir' => $data['pendidikan_terakhir'],
        ]);

        $this->assertDatabaseHas('pengguna', [
            'nama' => $data['nama'],
            'email' => $data['email'],
            'peran' => 'pengajar',
        ]);

        $this->assertDatabaseHas('users', [
            'name' => $data['nama'],
            'email' => $data['email'],
            'role' => 'pengajar',
        ]);
    }

    // GET - Menampilkan daftar pengajar
    public function test_admin_dapat_melihat_daftar_pengajar(): void
    {
        $pengajar = $this->buatPengajar();

        $this->get('/pengajar')
            ->assertOk()
            ->assertSee($pengajar->pengguna->nama);
    }

    // GET - Menampilkan detail pengajar
    public function test_admin_dapat_melihat_detail_pengajar(): void
    {
        $pengajar = $this->buatPengajar();

        $this->get('/pengajar/'.$pengajar->getKey())
            ->assertOk()
            ->assertSee($pengajar->pengguna->nama)
            ->assertSee($pengajar->nidn)
            ->assertSee($pengajar->biografi);
    }

    // PUT - Memperbarui seluruh profil pengajar
    public function test_admin_dapat_memperbarui_seluruh_profil(): void
    {
        $pengajar = $this->buatPengajar();

        $dataBaru = [
            'nama' => 'Andini Putri Rahma',
            'email' => 'andini.rahma@example.com',
            'nidn' => '199805120098',
            'biografi' => 'Pengajar matematika dan statistika.',
            'pendidikan_terakhir' => 'S2 Pendidikan Matematika',
        ];

        $response = $this->put(
            '/pengajar/'.$pengajar->getKey(),
            $dataBaru
        );

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('sukses');

        $this->assertDatabaseHas('pengajar', [
            'id_pengajar' => $pengajar->getKey(),
            'nidn' => $dataBaru['nidn'],
            'biografi' => $dataBaru['biografi'],
            'pendidikan_terakhir' => $dataBaru['pendidikan_terakhir'],
        ]);

        $this->assertDatabaseHas('pengguna', [
            'id_pengguna' => $pengajar->id_pengguna,
            'nama' => $dataBaru['nama'],
            'email' => $dataBaru['email'],
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $pengajar->id_pengguna,
            'name' => $dataBaru['nama'],
            'email' => $dataBaru['email'],
        ]);
    }

    // PATCH - Memperbarui biografi saja
    public function test_admin_dapat_memperbarui_biografi_saja(): void
    {
        $pengajar = $this->buatPengajar();

        $nidnLama = $pengajar->nidn;
        $pendidikanLama = $pengajar->pendidikan_terakhir;
        $namaLama = $pengajar->pengguna->nama;
        $emailLama = $pengajar->pengguna->email;

        $biografiBaru = 'Pengajar matematika dan analisis data.';

        $response = $this->patch(
            '/pengajar/'.$pengajar->getKey(),
            ['biografi' => $biografiBaru]
        );

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('sukses');

        $pengajar->refresh();

        $this->assertEquals($biografiBaru, $pengajar->biografi);
        $this->assertEquals($nidnLama, $pengajar->nidn);
        $this->assertEquals(
            $pendidikanLama,
            $pengajar->pendidikan_terakhir
        );

        $this->assertEquals($namaLama, $pengajar->pengguna->nama);
        $this->assertEquals($emailLama, $pengajar->pengguna->email);
    }

    // Validasi email duplikat
    public function test_sistem_menolak_email_duplikat(): void
    {
        $this->buatPengajar();

        $data = $this->dataPengajar();
        $data['nidn'] = '199805120097';

        $this->post('/pengajar', $data)
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('pengajar', [
            'nidn' => $data['nidn'],
        ]);
    }

    // Validasi NIDN duplikat
    public function test_sistem_menolak_nidn_duplikat(): void
    {
        $this->buatPengajar();

        $data = $this->dataPengajar();
        $data['email'] = 'pengajar.lain@example.com';

        $this->post('/pengajar', $data)
            ->assertSessionHasErrors('nidn');

        $this->assertDatabaseMissing('users', [
            'email' => $data['email'],
        ]);
    }

    // Validasi kolom wajib
    public function test_sistem_menolak_data_wajib_kosong(): void
    {
        $this->post('/pengajar', [])
            ->assertSessionHasErrors([
                'nama',
                'email',
                'nidn',
            ]);
    }

    // DELETE - Menghapus profil dan akun pengajar
    public function test_admin_dapat_menghapus_pengajar_tanpa_kelas(): void
    {
        $pengajar = $this->buatPengajar();

        $idPengajar = $pengajar->getKey();
        $idPengguna = $pengajar->id_pengguna;
        $email = $pengajar->pengguna->email;

        $response = $this->delete('/pengajar/'.$idPengajar);

        $response->assertRedirect();
        $response->assertSessionHas('sukses');

        $this->assertDatabaseMissing('pengajar', [
            'id_pengajar' => $idPengajar,
        ]);

        $this->assertDatabaseMissing('pengguna', [
            'id_pengguna' => $idPengguna,
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => $email,
        ]);
    }

    // Hak akses - Siswa tidak dapat menambahkan pengajar
    public function test_siswa_tidak_dapat_menambahkan_pengajar(): void
    {
        $siswa = User::factory()->create([
            'name' => 'Siswa Testing',
            'email' => 'siswa.testing@example.com',
            'role' => 'siswa',
        ]);

        $this->actingAs($siswa)
            ->post('/pengajar', $this->dataPengajar())
            ->assertForbidden();
    }

    // Hak akses - Pengajar tidak dapat menambahkan pengajar
    public function test_pengajar_tidak_dapat_menambahkan_pengajar(): void
    {
        $user = User::factory()->create([
            'name' => 'Pengajar Testing',
            'email' => 'guru.testing@example.com',
            'role' => 'pengajar',
        ]);

        $this->actingAs($user)
            ->post('/pengajar', $this->dataPengajar())
            ->assertForbidden();
    }

    // DELETE - Menolak penghapusan pengajar dengan kelas aktif
    public function test_sistem_menolak_penghapusan_pengajar_dengan_kelas_aktif(): void
    {
        $this->seed();

        $kelas = Kelas::where('status_aktif', true)
            ->firstOrFail();

        $pengajar = Pengajar::findOrFail($kelas->id_pengajar);

        $this->delete('/pengajar/'.$pengajar->getKey())
            ->assertRedirect()
            ->assertSessionHas(
                'gagal',
                'Penghapusan ditolak. Pengajar masih mengelola kelas aktif.'
            );

        $this->assertDatabaseHas('pengajar', [
            'id_pengajar' => $pengajar->getKey(),
        ]);

        $this->assertDatabaseHas('kelas', [
            'id_kelas' => $kelas->id_kelas,
            'id_pengajar' => $pengajar->getKey(),
            'status_aktif' => true,
        ]);
    }

    // DELETE - Melindungi riwayat kelas nonaktif
    public function test_sistem_melindungi_riwayat_kelas_nonaktif(): void
    {
        $this->seed();

        $kelas = Kelas::firstOrFail();

        $pengajar = Pengajar::findOrFail($kelas->id_pengajar);

        Kelas::where(
            'id_pengajar',
            $pengajar->getKey()
        )->update([
            'status_aktif' => false,
        ]);

        $this->delete('/pengajar/'.$pengajar->getKey())
            ->assertRedirect()
            ->assertSessionHas(
                'gagal',
                'Penghapusan ditolak. Pengajar masih memiliki riwayat kelas. Alihkan pengampu kelas terlebih dahulu.'
            );

        $this->assertDatabaseHas('pengajar', [
            'id_pengajar' => $pengajar->getKey(),
        ]);

        $this->assertDatabaseHas('kelas', [
            'id_kelas' => $kelas->id_kelas,
            'id_pengajar' => $pengajar->getKey(),
            'status_aktif' => false,
        ]);
    }

    // BA-11 - REGRESSION: PATCH tanpa field valid tidak boleh dianggap berhasil.
    public function test_patch_profil_pengajar_tanpa_data_ditolak(): void
    {
        $pengajar = $this->buatPengajar();

        $dataAwal = $pengajar->getAttributes();
        $penggunaAwal = $pengajar->pengguna->getAttributes();

        $response = $this->patch(
            '/pengajar/'.$pengajar->getKey(),
            []
        );

        $response->assertSessionHasErrors('data');

        $pengajar->refresh();

        $this->assertEquals(
            $dataAwal,
            $pengajar->getAttributes()
        );

        $this->assertEquals(
            $penggunaAwal,
            $pengajar->pengguna->getAttributes()
        );
    }
}
