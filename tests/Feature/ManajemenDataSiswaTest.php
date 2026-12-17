<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Siswa;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ManajemenDataSiswaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Testing',
            'role' => 'admin',
        ]);
    }

    private function dataSiswa(array $override = []): array
    {
        return array_merge([
            'nama' => 'Siswa Testing BA10',
            'email' => 'siswa.ba10@example.test',
            'password' => 'Testing123!',
            'nis' => '2026999999',
            'tanggal_lahir' => '2010-05-15',
            'alamat' => 'Jl. Testing No. 10, Bandung',
        ], $override);
    }

    private function buatSiswa(): Siswa
    {
        $user = User::factory()->create([
            'name' => 'Siswa Awal',
            'email' => 'siswa.awal@example.test',
            'role' => 'siswa',
        ]);

        return Siswa::updateOrCreate(
            ['id_pengguna' => $user->id],
            [
                'nis' => '2026999990',
                'tanggal_lahir' => '2010-05-15',
                'alamat' => 'Alamat Awal',
            ]
        );
    }

    // TEST 01 - POST: Tambah siswa

    public function test_admin_dapat_menambahkan_siswa(): void
    {
        $data = $this->dataSiswa();

        $response = $this->actingAs($this->admin)
            ->post(route('admin.pengguna.siswa.store'), $data);

        $response->assertRedirect(route('admin.pengguna.index'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => $data['email'],
            'role' => 'siswa',
        ]);

        $pengguna = Pengguna::where('email', $data['email'])
            ->firstOrFail();

        $this->assertDatabaseHas('pengguna', [
            'email' => $data['email'],
            'nama' => $data['nama'],
            'peran' => 'siswa',
        ]);

        $this->assertDatabaseHas('siswa', [
            'id_pengguna' => $pengguna->id_pengguna,
            'nis' => $data['nis'],
            'tanggal_lahir' => $data['tanggal_lahir'],
            'alamat' => $data['alamat'],
        ]);

        $user = User::where('email', $data['email'])
            ->firstOrFail();

        $this->assertTrue(
            Hash::check($data['password'], $user->password)
        );
    }

    // TEST 02 - POST: Email duplikat

    public function test_sistem_menolak_email_duplikat(): void
    {
        $siswa = $this->buatSiswa();
        $jumlahAwal = Siswa::count();

        $response = $this->actingAs($this->admin)
            ->post(
                route('admin.pengguna.siswa.store'),
                $this->dataSiswa([
                    'email' => $siswa->pengguna->email,
                ])
            );

        $response->assertSessionHasErrors('email');

        $this->assertDatabaseCount('siswa', $jumlahAwal);
    }

    // TEST 03 - POST: NIS duplikat

    public function test_sistem_menolak_nis_duplikat(): void
    {
        $siswa = $this->buatSiswa();
        $jumlahAwal = Siswa::count();

        $response = $this->actingAs($this->admin)
            ->post(
                route('admin.pengguna.siswa.store'),
                $this->dataSiswa([
                    'nis' => $siswa->nis,
                ])
            );

        $response->assertSessionHasErrors('nis');

        $this->assertDatabaseCount('siswa', $jumlahAwal);

        $this->assertDatabaseMissing('users', [
            'email' => 'siswa.ba10@example.test',
        ]);
    }

    // TEST 04 - POST: Kolom wajib kosong

    public function test_sistem_menolak_kolom_wajib_kosong(): void
    {
        $jumlahAwal = Siswa::count();

        $response = $this->actingAs($this->admin)
            ->post(route('admin.pengguna.siswa.store'), []);

        $response->assertSessionHasErrors([
            'nama',
            'email',
            'password',
            'nis',
        ]);

        $this->assertDatabaseCount('siswa', $jumlahAwal);
    }

    // TEST 05 - GET: Daftar siswa

    public function test_admin_dapat_melihat_daftar_siswa(): void
    {
        $siswa = $this->buatSiswa();

        $response = $this->actingAs($this->admin)
            ->get(route('admin.pengguna.index'));

        $response->assertOk();
        $response->assertSee($siswa->nis);
        $response->assertSee($siswa->pengguna->nama);
    }

    // TEST 06 - GET: Detail siswa

    public function test_admin_dapat_melihat_detail_siswa(): void
    {
        $siswa = $this->buatSiswa();

        $response = $this->actingAs($this->admin)
            ->get(route(
                'admin.pengguna.siswa.show',
                $siswa->id_siswa
            ));

        $response->assertOk();
        $response->assertSee($siswa->nis);
        $response->assertSee($siswa->pengguna->nama);
        $response->assertSee($siswa->pengguna->email);
    }

    // TEST 07 - PUT: Perbarui data siswa

    public function test_admin_dapat_memperbarui_data_siswa(): void
    {
        $siswa = $this->buatSiswa();

        $data = [
            'nama' => 'Siswa Setelah Update',
            'email' => 'siswa.update@example.test',
            'nis' => $siswa->nis,
            'tanggal_lahir' => '2010-06-20',
            'alamat' => 'Alamat Setelah Update',
        ];

        $response = $this->actingAs($this->admin)
            ->put(
                route(
                    'admin.pengguna.siswa.update',
                    $siswa->id_siswa
                ),
                $data
            );

        $response->assertRedirect(route(
            'admin.pengguna.siswa.show',
            $siswa->id_siswa
        ));

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'name' => $data['nama'],
            'email' => $data['email'],
        ]);

        $this->assertDatabaseHas('pengguna', [
            'id_pengguna' => $siswa->id_pengguna,
            'nama' => $data['nama'],
            'email' => $data['email'],
        ]);

        $this->assertDatabaseHas('siswa', [
            'id_siswa' => $siswa->id_siswa,
            'alamat' => $data['alamat'],
            'tanggal_lahir' => $data['tanggal_lahir'],
        ]);
    }

    // TEST 08 - PUT: Email duplikat

    public function test_update_menolak_email_duplikat(): void
    {
        $siswa = $this->buatSiswa();
        $emailAwal = $siswa->pengguna->email;

        $response = $this->actingAs($this->admin)
            ->put(
                route(
                    'admin.pengguna.siswa.update',
                    $siswa->id_siswa
                ),
                [
                    'nama' => 'Siswa Update',
                    'email' => $this->admin->email,
                    'nis' => $siswa->nis,
                    'alamat' => 'Alamat Update',
                ]
            );

        $response->assertSessionHasErrors('email');

        $this->assertDatabaseHas('pengguna', [
            'id_pengguna' => $siswa->id_pengguna,
            'email' => $emailAwal,
        ]);
    }

    // TEST 09 - PATCH: Perbarui satu kolom

    public function test_admin_dapat_memperbarui_satu_kolom(): void
    {
        $siswa = $this->buatSiswa();

        $response = $this->actingAs($this->admin)
            ->patch(
                route(
                    'admin.pengguna.siswa.patch',
                    $siswa->id_siswa
                ),
                [
                    'alamat' => 'Alamat Baru PATCH',
                ]
            );

        $response->assertRedirect(route(
            'admin.pengguna.siswa.show',
            $siswa->id_siswa
        ));

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('siswa', [
            'id_siswa' => $siswa->id_siswa,
            'alamat' => 'Alamat Baru PATCH',
        ]);
    }

    // TEST 10 - PATCH: Kolom lain tidak berubah

    public function test_patch_tidak_mengubah_kolom_lain(): void
    {
        $siswa = $this->buatSiswa();

        $dataAwal = $siswa->getAttributes();
        $penggunaAwal = $siswa->pengguna->getAttributes();

        $response = $this->actingAs($this->admin)
            ->patch(
                route(
                    'admin.pengguna.siswa.patch',
                    $siswa->id_siswa
                ),
                [
                    'alamat' => 'Alamat Baru',
                ]
            );

        $response->assertSessionHasNoErrors();

        $siswa->refresh();

        foreach ($dataAwal as $kolom => $nilai) {
            if ($kolom !== 'alamat') {
                $this->assertEquals(
                    $nilai,
                    $siswa->getAttributes()[$kolom]
                );
            }
        }

        $this->assertEquals(
            $penggunaAwal,
            $siswa->pengguna->getAttributes()
        );

        $this->assertEquals('Alamat Baru', $siswa->alamat);
    }

    // TEST 11 - PATCH: Tanpa data

    public function test_patch_tanpa_data_ditolak(): void
    {
        $siswa = $this->buatSiswa();

        $response = $this->actingAs($this->admin)
            ->patch(
                route(
                    'admin.pengguna.siswa.patch',
                    $siswa->id_siswa
                ),
                []
            );

        $response->assertSessionHasErrors('data');

        $this->assertDatabaseHas('siswa', [
            'id_siswa' => $siswa->id_siswa,
            'alamat' => 'Alamat Awal',
        ]);
    }

    // TEST 12 - DELETE: Hapus siswa

    public function test_admin_dapat_menghapus_siswa(): void
    {
        $siswa = $this->buatSiswa();

        $idSiswa = $siswa->id_siswa;
        $idPengguna = $siswa->id_pengguna;
        $email = $siswa->pengguna->email;

        $response = $this->actingAs($this->admin)
            ->delete(route(
                'admin.pengguna.siswa.destroy',
                $idSiswa
            ));

        $response->assertRedirect(
            route('admin.pengguna.index')
        );

        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('siswa', [
            'id_siswa' => $idSiswa,
        ]);

        $this->assertDatabaseMissing('pengguna', [
            'id_pengguna' => $idPengguna,
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => $email,
        ]);
    }

    // TEST 13 - AUTH: Pengunjung belum login

    public function test_pengunjung_tidak_dapat_mengakses_admin(): void
    {
        $response = $this->get(
            route('admin.pengguna.index')
        );

        $response->assertRedirect(route('login'));
    }

    // TEST 14 - AUTH: Siswa bukan admin

    public function test_siswa_tidak_dapat_mengakses_admin(): void
    {
        $user = User::factory()->create([
            'role' => 'siswa',
        ]);

        $response = $this->actingAs($user)
            ->get(route('admin.pengguna.index'));

        $response->assertForbidden();
    }

    // TEST 15 - REGRESSION: Label kolom tabel data siswa

    public function test_daftar_siswa_menampilkan_label_kolom_yang_jelas(): void
    {
        $siswa = $this->buatSiswa();

        $response = $this->actingAs($this->admin)
            ->get('/siswa');

        $response->assertOk();

        $response->assertSee(
            '<th>Nama Siswa</th>',
            false
        );

        $response->assertSee(
            '<th>Jenjang Pendidikan</th>',
            false
        );

        $response->assertDontSee(
            '<th>Nama</th>',
            false
        );

        $response->assertSee($siswa->nis);
        $response->assertSee($siswa->pengguna->nama);
    }

    // TEST 16 - POST: NIS harus tepat 10 digit

    public function test_tambah_siswa_menolak_format_nis_tidak_valid(): void
    {
        foreach (['123456789', '12345678901', 'ABC1234567'] as $nis) {
            $response = $this->actingAs($this->admin)
                ->post(
                    route('admin.pengguna.siswa.store'),
                    $this->dataSiswa(['nis' => $nis])
                );

            $response->assertSessionHasErrors('nis');
        }

        $this->assertDatabaseMissing('users', [
            'email' => 'siswa.ba10@example.test',
        ]);
    }

    // TEST 17 - PUT: NIS tidak valid ditolak

    public function test_update_siswa_menolak_format_nis_tidak_valid(): void
    {
        $siswa = $this->buatSiswa();
        $nisAwal = $siswa->nis;

        $response = $this->actingAs($this->admin)
            ->put(
                route('admin.pengguna.siswa.update', $siswa->id_siswa),
                [
                    'nama' => $siswa->pengguna->nama,
                    'email' => $siswa->pengguna->email,
                    'nis' => 'ABC123',
                ]
            );

        $response->assertSessionHasErrors('nis');

        $this->assertDatabaseHas('siswa', [
            'id_siswa' => $siswa->id_siswa,
            'nis' => $nisAwal,
        ]);
    }

    // TEST 18 - PATCH: NIS tidak valid ditolak

    public function test_patch_siswa_menolak_format_nis_tidak_valid(): void
    {
        $siswa = $this->buatSiswa();
        $nisAwal = $siswa->nis;

        $response = $this->actingAs($this->admin)
            ->patch(
                route('admin.pengguna.siswa.patch', $siswa->id_siswa),
                ['nis' => '12345678901']
            );

        $response->assertSessionHasErrors('nis');

        $this->assertDatabaseHas('siswa', [
            'id_siswa' => $siswa->id_siswa,
            'nis' => $nisAwal,
        ]);
    }
}
