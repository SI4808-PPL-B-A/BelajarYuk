<?php

namespace Tests\Browser;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi19PengumumanDuskTest extends DuskTestCase
{
    use DatabaseTruncation;

    private User $admin;
    private User $pengajar;
    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name'  => 'Admin Pengumuman Dusk',
            'email' => 'admin.pbi19@belajaryuk.com',
            'role'  => 'admin',
        ]);

        $this->pengajar = User::factory()->create([
            'name'  => 'Pengajar Pengumuman Dusk',
            'email' => 'pengajar.pbi19@belajaryuk.com',
            'role'  => 'pengajar',
        ]);

        $this->siswa = User::factory()->create([
            'name'  => 'Siswa Pengumuman Dusk',
            'email' => 'siswa.pbi19@belajaryuk.com',
            'role'  => 'siswa',
        ]);
    }

    public function test_admin_crud_pengumuman_dan_tayang_di_portal_siswa_serta_dark_mode(): void
    {
        $judulBaru = 'Pengumuman Ujian Akhir Semester Dusk';
        $judulDiubah = 'Pengumuman Ujian Akhir Semester Revisi';

        $this->browse(function (Browser $browser) use ($judulBaru, $judulDiubah) {
            $browser->loginAs($this->admin)
                ->visit('/admin/pengumuman')
                ->waitForText('Kelola Pengumuman', 10)
                ->press('Buat Pengumuman')
                ->waitFor('#createModal:not(.hidden)', 5)
                ->within('#createModal form', function (Browser $form) use ($judulBaru) {
                    $form->type('judul', $judulBaru)
                        ->select('peran_sasaran', 'siswa')
                        ->select('status', 'tayang')
                        ->type('isi', 'Harap seluruh siswa mempersiapkan materi ujian minggu depan.');
                })
                ->waitForReload(fn (Browser $b) => $b->within('#createModal form', fn (Browser $f) => $f->press('Simpan Pengumuman')))
                ->assertSee('Pengumuman baru berhasil dipublikasikan!')
                ->assertSee($judulBaru);

            // Uji ubah pengumuman via modal edit
            $browser->press('Ubah')
                ->waitFor('#editModal:not(.hidden)', 5)
                ->within('#editModal form', function (Browser $form) use ($judulDiubah) {
                    $form->clear('judul')
                        ->type('judul', $judulDiubah);
                })
                ->waitForReload(fn (Browser $b) => $b->within('#editModal form', fn (Browser $f) => $f->press('Simpan Perubahan')))
                ->assertSee('Pengumuman berhasil diperbarui.')
                ->assertSee($judulDiubah);

            // Verifikasi pengumuman muncul di portal Siswa dan uji Dark Mode Stitch
            $browser->loginAs($this->siswa)
                ->visit('/siswa/pengumuman')
                ->waitForText('Papan Pengumuman', 10)
                ->assertSee($judulDiubah);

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
            $this->assertNotSame('rgb(250, 250, 250)', $cekDark['bodyBg']);
            $this->assertNotSame('rgb(255, 255, 255)', $cekDark['bodyBg']);
            $this->assertNotSame('rgb(255, 255, 255)', $cekDark['panelBg']);

            $browser->script("document.getElementById('btn-toggle-tema').click();");

            // Pengajar tidak melihat pengumuman khusus siswa
            $browser->loginAs($this->pengajar)
                ->visit('/pengajar/pengumuman')
                ->waitForText('Pengumuman & Koordinasi Pengajar', 10)
                ->assertDontSee($judulDiubah);

            // Admin menarik dan menghapus pengumuman
            $browser->loginAs($this->admin)
                ->visit('/admin/pengumuman')
                ->waitForReload(fn (Browser $b) => $b->press('Tarik')->acceptDialog())
                ->assertSee('Status pengumuman diubah menjadi: draf.')
                ->waitForReload(fn (Browser $b) => $b->press('Hapus')->acceptDialog())
                ->assertSee('Pengumuman berhasil dihapus.')
                ->assertDontSee($judulDiubah);
        });
    }

    public function test_rbac_pengumuman_memblokir_siswa_dan_mengalihkan_guest(): void
    {
        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Pengumuman RBAC',
            'isi'            => 'Konten publik.',
            'tanggal_tayang' => now()->subMinute(),
            'peran_sasaran'  => 'semua',
            'status'         => 'tayang',
        ]);

        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/admin/pengumuman')
                ->assertPathIs('/login');

            $browser->loginAs($this->siswa)
                ->visit('/admin/pengumuman')
                ->assertSee('403');
        });
    }
}
