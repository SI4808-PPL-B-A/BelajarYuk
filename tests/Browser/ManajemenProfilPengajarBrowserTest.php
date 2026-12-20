<?php

namespace Tests\Browser;

use App\Models\User;
use App\Models\Pengajar;
use App\Models\Pengguna;
use App\Models\Kelas;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ManajemenProfilPengajarBrowserTest extends DuskTestCase
{
    public function test_admin_dapat_mengelola_profil_pengajar(): void
    {
        $this->assertSame(
            'dusk.sqlite',
            basename(DB::connection()->getDatabaseName())
        );

        $admin = User::where('role', 'admin')->firstOrFail();

        $email = 'dusk.ba11.' . uniqid() . '@example.test';
        $nidn = (string) random_int(800000000000, 899999999999);

        try {
            $this->browse(function (Browser $browser) use (
                $admin,
                $email,
                $nidn
            ) {
                // 1. Login dan membuka daftar pengajar

                $browser->loginAs($admin)
                    ->visit('/pengajar')
                    ->assertPathIs('/pengajar');

                // 2. POST - Menambahkan profil pengajar

                $browser->visit('/pengajar/baru')
                    ->waitForText('Tambah Pengajar Baru')
                    ->type('nama', 'Pengajar Dusk BA11')
                    ->type('nidn', $nidn)
                    ->type('email', $email)
                    ->type('biografi', 'Biografi awal pengajar.')
                    ->type(
                        'pendidikan_terakhir',
                        'S1 Pendidikan Matematika'
                    )
                    ->press('Simpan Pengajar')
                    ->waitForText('Pengajar berhasil dibuat.');

                $pengajar = Pengajar::where('nidn', $nidn)
                    ->firstOrFail();

                $id = $pengajar->id_pengajar;
                $idPengguna = $pengajar->id_pengguna;

                // 3. GET - Melihat daftar pengajar

                $browser->visit('/pengajar')
                    ->waitForText('Pengajar Dusk BA11')
                    ->assertSee($nidn);

                // 4. GET - Melihat detail profil

                $browser->visit("/pengajar/{$id}")
                    ->waitForText('Pengajar Dusk BA11')
                    ->assertSee($email)
                    ->assertSee($nidn)
                    ->assertSee('Biografi awal pengajar.');

                // 5. PUT - Memperbarui seluruh profil

                $browser->visit("/pengajar/{$id}/ubah")
                    ->waitForText('Perbarui Profil Pengajar')
                    ->type('nama', 'Pengajar Dusk Updated')
                    ->type('email', $email)
                    ->type('nidn', $nidn)
                    ->type('biografi', 'Biografi setelah PUT.')
                    ->type(
                        'pendidikan_terakhir',
                        'S2 Pendidikan Matematika'
                    )
                    ->press('Simpan Perubahan')
                    ->waitForText(
                        'Seluruh data berhasil diperbarui.'
                    )
                    ->assertSee('Pengajar Dusk Updated')
                    ->assertSee('S2 Pendidikan Matematika');

                // 6. PATCH - Memperbarui biografi saja

                $browser->type(
                    '#biografi-patch',
                    'Biografi terbaru melalui PATCH.'
                )
                    ->press('Simpan Biografi')
                    ->waitForText(
                        'Sebagian data berhasil diperbarui.'
                    )
                    ->assertSee(
                        'Biografi terbaru melalui PATCH.'
                    );

                $this->assertDatabaseHas('pengajar', [
                    'id_pengajar' => $id,
                    'nidn' => $nidn,
                    'biografi' => 'Biografi terbaru melalui PATCH.',
                    'pendidikan_terakhir' =>
                        'S2 Pendidikan Matematika',
                ]);

                $this->assertDatabaseHas('pengguna', [
                    'id_pengguna' => $idPengguna,
                    'nama' => 'Pengajar Dusk Updated',
                    'email' => $email,
                ]);

                // 7. DELETE - Membatalkan penghapusan

                $browser->press('Hapus permanen')
                    ->waitForDialog()
                    ->dismissDialog()
                    ->assertSee('Pengajar Dusk Updated');

                $this->assertDatabaseHas('pengajar', [
                    'id_pengajar' => $id,
                ]);

                // 8. DELETE - Menyetujui penghapusan

                $browser->press('Hapus permanen')
                    ->waitForDialog()
                    ->acceptDialog()
                    ->waitForText('Pengajar berhasil dihapus.')
                    ->assertDontSee('Pengajar Dusk Updated');

                $this->assertDatabaseMissing('pengajar', [
                    'id_pengajar' => $id,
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
                    ->where('peran', 'pengajar')
                    ->first();

                if ($pengguna) {
                    Pengajar::where(
                        'id_pengguna',
                        $pengguna->id_pengguna
                    )->delete();

                    $pengguna->delete();
                }

                User::where('email', $email)
                    ->where('role', 'pengajar')
                    ->delete();
            });
        }
    }

    public function test_pengajar_dengan_kelas_aktif_tidak_dapat_dihapus(): void
    {
        $this->assertSame(
            'dusk.sqlite',
            basename(DB::connection()->getDatabaseName())
        );

        $admin = User::where('role', 'admin')->firstOrFail();

        $kelas = Kelas::where('status_aktif', true)
            ->firstOrFail();

        $pengajar = Pengajar::findOrFail(
            $kelas->id_pengajar
        );

        $id = $pengajar->id_pengajar;

        $this->browse(function (Browser $browser) use (
            $admin,
            $id
        ) {
            $browser->loginAs($admin)
                ->visit("/pengajar/{$id}")
                ->waitForText('Hapus permanen')
                ->press('Hapus permanen')
                ->waitForDialog()
                ->acceptDialog()
                ->waitForText(
                    'Penghapusan ditolak. Pengajar masih mengelola kelas aktif.'
                );
        });

        $this->assertDatabaseHas('pengajar', [
            'id_pengajar' => $id,
        ]);

        $this->assertDatabaseHas('kelas', [
            'id_kelas' => $kelas->id_kelas,
            'id_pengajar' => $id,
            'status_aktif' => true,
        ]);
    }
}
