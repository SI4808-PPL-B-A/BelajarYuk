<?php

namespace Tests\Browser;

use App\Models\User;
use App\Models\Siswa;
use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ManajemenDataSiswaBrowserTest extends DuskTestCase
{
    public function test_admin_dapat_mengelola_data_siswa(): void
    {
        $this->assertSame(
            'database-dusk-ba10.sqlite',
            basename(DB::connection()->getDatabaseName())
        );

        $admin = User::where('role', 'admin')->firstOrFail();

        $email = 'dusk.ba10.' . uniqid() . '@example.test';
        $nis = (string) random_int(8000000000, 8999999999);

        try {
            $this->browse(function (Browser $browser) use (
                $admin,
                $email,
                $nis
            ) {
                // 1. Login dan membuka manajemen siswa

                $browser->loginAs($admin)
                    ->visit(route('admin.pengguna.index'))
                    ->waitForText('Manajemen Siswa')
                    ->assertSee('Manajemen Siswa');

                // 2. POST - Menambahkan siswa

                $browser->script("openModal('modalSiswa')");

                $browser->waitFor('#nama_siswa')
                    ->type('#nama_siswa', 'Siswa Dusk BA10')
                    ->type('#email_siswa', $email)
                    ->type('#nis_siswa', $nis)
                    ->type('#password_siswa', 'DuskBA10!2026')
                    ->type('#alamat_siswa', 'Alamat Awal Dusk')
                    ->click('#modalSiswa button[type="submit"]')
                    ->waitForText('Data siswa berhasil ditambahkan.')
                    ->assertSee($email);

                $pengguna = Pengguna::where('email', $email)
                    ->firstOrFail();

                $siswa = Siswa::where(
                    'id_pengguna',
                    $pengguna->id_pengguna
                )->firstOrFail();

                // 3. GET - Melihat detail siswa

                $browser->visit(route(
                    'admin.pengguna.siswa.show',
                    $siswa->id_siswa
                ))
                    ->waitForText('Siswa Dusk BA10')
                    ->assertSee($email)
                    ->assertSee($nis);

                // 4. PUT - Mengubah data siswa

                $browser->type('nama', 'Siswa Dusk Updated')
                    ->press('Simpan Perubahan')
                    ->waitForText('Data siswa berhasil diperbarui.')
                    ->assertSee('Siswa Dusk Updated');

                // 5. PATCH - Mengubah alamat saja

                $browser->type(
                    '#alamat_patch',
                    'Alamat Baru Dusk'
                )
                    ->press('Perbarui Alamat')
                    ->waitForText(
                        'Sebagian data siswa berhasil diperbarui.'
                    );

                $this->assertDatabaseHas('siswa', [
                    'id_siswa' => $siswa->id_siswa,
                    'nis' => $nis,
                    'alamat' => 'Alamat Baru Dusk',
                ]);

                $this->assertDatabaseHas('pengguna', [
                    'id_pengguna' => $pengguna->id_pengguna,
                    'nama' => 'Siswa Dusk Updated',
                    'email' => $email,
                ]);

                // 6. DELETE - Membatalkan penghapusan

                $deleteForm = 'form[action="' . route(
                    'admin.pengguna.siswa.destroy',
                    $siswa->id_siswa
                ) . '"]';

                $browser->visit(route('admin.pengguna.index'))
                    ->waitForText($email)
                    ->with($deleteForm, function (Browser $form) {
                        $form->press('Hapus');
                    })
                    ->waitForDialog()
                    ->dismissDialog()
                    ->assertSee($email);

                $this->assertDatabaseHas('siswa', [
                    'id_siswa' => $siswa->id_siswa,
                ]);

                // 7. DELETE - Menyetujui penghapusan

                $browser->with(
                    $deleteForm,
                    function (Browser $form) {
                        $form->press('Hapus');
                    }
                )
                    ->waitForDialog()
                    ->acceptDialog()
                    ->waitForText('Data siswa berhasil dihapus.')
                    ->assertDontSee($email);

                $this->assertDatabaseMissing('siswa', [
                    'id_siswa' => $siswa->id_siswa,
                ]);

                $this->assertDatabaseMissing('pengguna', [
                    'email' => $email,
                ]);

                $this->assertDatabaseMissing('users', [
                    'email' => $email,
                ]);
            });
        } finally {
            // Membersihkan data dummy apabila testing gagal.

            DB::transaction(function () use ($email) {
                $pengguna = Pengguna::where('email', $email)
                    ->where('peran', 'siswa')
                    ->first();

                if ($pengguna) {
                    Siswa::where(
                        'id_pengguna',
                        $pengguna->id_pengguna
                    )->delete();

                    $pengguna->delete();
                }

                User::where('email', $email)
                    ->where('role', 'siswa')
                    ->delete();
            });
        }
    }
}