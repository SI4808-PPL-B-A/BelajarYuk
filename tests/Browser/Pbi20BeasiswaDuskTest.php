<?php

namespace Tests\Browser;

use App\Models\ProgramPendidikan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi20BeasiswaDuskTest extends DuskTestCase
{
    use DatabaseTruncation;

    private User $admin;
    private User $pengajar;
    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name'  => 'Admin Beasiswa Dusk',
            'email' => 'admin.pbi20@belajaryuk.com',
            'role'  => 'admin',
        ]);

        $this->pengajar = User::factory()->create([
            'name'  => 'Pengajar Beasiswa Dusk',
            'email' => 'pengajar.pbi20@belajaryuk.com',
            'role'  => 'pengajar',
        ]);

        $this->siswa = User::factory()->create([
            'name'  => 'Siswa Beasiswa Dusk',
            'email' => 'siswa.pbi20@belajaryuk.com',
            'role'  => 'siswa',
        ]);
    }

    public function test_admin_crud_beasiswa_dan_portal_siswa_pengajar_serta_dark_mode(): void
    {
        $namaAwal = 'Beasiswa Prestasi Dusk 2026';
        $namaBaru = 'Beasiswa Prestasi Dusk Revisi';
        $tenggat = now()->addDays(15)->format('Y-m-d');

        $this->browse(function (Browser $browser) use ($namaAwal, $namaBaru, $tenggat) {
            $browser->loginAs($this->admin)
                ->visit('/admin/beasiswa')
                ->waitForText('Kelola Beasiswa & Program Pendidikan', 10)
                ->press('Tambah Program')
                ->waitFor('#beasiswaCreateModal:not(.hidden)', 5)
                ->within('#beasiswaCreateModal form', function (Browser $form) use ($namaAwal, $tenggat) {
                    $form->type('nama_program', $namaAwal)
                        ->value('input[name="tenggat"]', $tenggat)
                        ->select('status', 'dibuka')
                        ->type('tautan_pendaftaran', 'https://beasiswa.belajaryuk.id/daftar')
                        ->type('deskripsi', 'Bantuan biaya penuh bagi pelajar berprestasi.')
                        ->type('persyaratan', 'Rapor minimal 85 dan aktif belajar.');
                })
                ->waitForReload(fn (Browser $b) => $b->within('#beasiswaCreateModal form', fn (Browser $f) => $f->press('Simpan Program')))
                ->assertSee('Program beasiswa berhasil ditambahkan.')
                ->assertSee($namaAwal);

            // Ubah nama program via modal edit
            $browser->press('Ubah')
                ->waitFor('#beasiswaEditModal:not(.hidden)', 5)
                ->within('#beasiswaEditModal form', function (Browser $form) use ($namaBaru) {
                    $form->clear('nama_program')
                        ->type('nama_program', $namaBaru);
                })
                ->waitForReload(fn (Browser $b) => $b->within('#beasiswaEditModal form', fn (Browser $f) => $f->press('Simpan Perubahan')))
                ->assertSee('Data program beasiswa berhasil diperbarui.')
                ->assertSee($namaBaru);

            // Siswa melihat katalog, detail, salin tautan, dan uji Dark Mode Stitch
            $browser->loginAs($this->siswa)
                ->visit('/siswa/beasiswa')
                ->waitForText('Beasiswa & Program Pendidikan', 10)
                ->assertSee($namaBaru)
                ->waitForReload(fn (Browser $b) => $b->clickLink('Lihat Detail'))
                ->assertSee($namaBaru)
                ->assertSee('Rapor minimal 85 dan aktif belajar.')
                ->click('#btn-salin-tautan')
                ->waitForText('Tautan Disalin!', 5);

            $browser->script("document.getElementById('btn-toggle-tema').click();");
            $browser->waitUsing(5, 100, fn () => ($browser->script("return document.documentElement.getAttribute('data-theme');")[0]) === 'dark');

            $cekDark = $browser->script("
                const panel = document.querySelector('.panel');
                return {
                    theme: document.documentElement.getAttribute('data-theme'),
                    bodyBg: getComputedStyle(document.body).backgroundColor,
                    panelBg: panel ? getComputedStyle(panel).backgroundColor : null,
                };
            ")[0];
            $this->assertSame('dark', $cekDark['theme']);
            $this->assertNotSame('rgb(255, 255, 255)', $cekDark['bodyBg']);
            $this->assertNotSame('rgb(255, 255, 255)', $cekDark['panelBg']);

            $browser->script("document.getElementById('btn-toggle-tema').click();");

            // Pengajar dapat mengakses katalog beasiswa
            $browser->loginAs($this->pengajar)
                ->visit('/pengajar/beasiswa')
                ->waitForText($namaBaru, 10)
                ->assertSee($namaBaru);

            // Admin tutup & hapus program
            $browser->loginAs($this->admin)
                ->visit('/admin/beasiswa')
                ->waitForReload(fn (Browser $b) => $b->press('Tutup'))
                ->assertSee('Status program berhasil diubah menjadi ditutup.')
                ->waitForReload(fn (Browser $b) => $b->press('Hapus')->acceptDialog())
                ->assertSee('Program beasiswa berhasil dihapus.')
                ->assertDontSee($namaBaru);
        });
    }

    public function test_rbac_beasiswa_mengalihkan_guest_dan_memblokir_siswa(): void
    {
        ProgramPendidikan::create([
            'nama_program' => 'Beasiswa RBAC',
            'status'       => 'dibuka',
        ]);

        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/siswa/beasiswa')
                ->assertPathIs('/login');

            $browser->loginAs($this->siswa)
                ->visit('/admin/beasiswa')
                ->assertSee('403');
        });
    }
}
