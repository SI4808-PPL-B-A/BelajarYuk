<?php

namespace Tests\Browser;

use App\Models\Pengguna;
use App\Models\Testimoni;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi21TestimoniTest extends DuskTestCase
{
    use DatabaseTruncation;

    private User $admin;
    private User $pengajar;
    private User $siswaA;
    private User $siswaB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name'  => 'Admin Moderasi',
            'email' => 'admin.dusk@belajaryuk.com',
            'role'  => 'admin',
        ]);

        $this->pengajar = User::factory()->create([
            'name'  => 'Pengajar Dusk',
            'email' => 'pengajar.dusk@belajaryuk.com',
            'role'  => 'pengajar',
        ]);

        $this->siswaA = User::factory()->create([
            'name'  => 'Siswa Dusk Satu',
            'email' => 'siswa.a.dusk@belajaryuk.com',
            'role'  => 'siswa',
        ]);

        $this->siswaB = User::factory()->create([
            'name'  => 'Siswa Dusk Dua',
            'email' => 'siswa.b.dusk@belajaryuk.com',
            'role'  => 'siswa',
        ]);
    }

    private function buatTestimoni(User $user, array $override = []): Testimoni
    {
        $pengguna = Pengguna::firstOrCreate(
            ['email' => $user->email],
            [
                'nama'        => $user->name,
                'kata_sandi'  => $user->password,
                'peran'       => $user->role,
                'dibuat_pada' => now(),
            ]
        );

        return Testimoni::create(array_merge([
            'id_pengguna'     => $pengguna->id_pengguna,
            'ulasan'          => 'Materi belajar di BelajarYuk sangat mudah dipahami oleh siswa.',
            'rating'          => 5,
            'status_moderasi' => 'menunggu',
            'tayang_pada'     => null,
        ], $override));
    }

    public function test_guest_diarahkan_ke_halaman_login_saat_mengakses_testimoni(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/siswa/testimoni')
                ->assertPathIs('/login')
                ->assertSee('Masuk ke BelajarYuk');

            $browser->visit('/pengajar/testimoni')
                ->assertPathIs('/login');

            $browser->visit('/admin/testimoni')
                ->assertPathIs('/login');
        });
    }

    public function test_siswa_dapat_mengirim_mengubah_dan_menghapus_testimoni_sendiri_serta_dark_mode(): void
    {
        $ulasanAwal = 'Materi BelajarYuk sangat terstruktur dan mudah dipahami siswa.';
        $ulasanBaru = 'Ulasan diperbarui lewat pengujian browser Laravel Dusk PBI-21.';

        $this->browse(function (Browser $browser) use ($ulasanAwal, $ulasanBaru) {
            $browser->visit('/login')
                ->type('email', $this->siswaA->email)
                ->type('password', 'password')
                ->waitForReload(fn (Browser $b) => $b->press('Masuk'))
                ->visit('/siswa/testimoni')
                ->waitForText('Testimoni & Penilaian BelajarYuk', 10)
                ->assertSee('Distribusi Penilaian')
                ->waitForReload(function (Browser $b) use ($ulasanAwal) {
                    $b->within('form[action$="/siswa/testimoni"]', function (Browser $form) use ($ulasanAwal) {
                        $form->select('rating', '5')
                            ->type('ulasan', $ulasanAwal)
                            ->press('Kirim Testimoni');
                    });
                })
                ->assertSee('Testimoni berhasil dikirim dan sedang menunggu moderasi admin.')
                ->assertSee('Riwayat Testimoni Saya')
                ->assertSee($ulasanAwal);

            // Uji Dark Mode Stitch pada halaman Testimoni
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

            $browser->click('summary.tombol-ubah-ulasan')
                ->waitForReload(function (Browser $b) use ($ulasanBaru) {
                    $b->within('details[open] form[action*="/siswa/testimoni/"]', function (Browser $form) use ($ulasanBaru) {
                        $form->select('rating', '4')
                            ->clear('ulasan')
                            ->type('ulasan', $ulasanBaru)
                            ->press('Simpan Perubahan');
                    });
                })
                ->assertSee('Testimoni berhasil diperbarui dan menunggu moderasi ulang.')
                ->assertSee($ulasanBaru);

            $browser->waitForReload(fn (Browser $b) => $b->press('Hapus')->acceptDialog())
                ->assertSee('Testimoni Anda berhasil dihapus.')
                ->assertDontSee($ulasanBaru);
        });
    }

    public function test_admin_menyetujui_testimoni_lalu_tampil_di_galeri_pengajar_dan_siswa_lain(): void
    {
        $ulasan = 'Belajar di platform ini membuat nilai ujian saya meningkat pesat.';

        $this->buatTestimoni($this->siswaA, [
            'ulasan'          => $ulasan,
            'rating'          => 5,
            'status_moderasi' => 'menunggu',
        ]);

        $this->browse(function (Browser $browser) use ($ulasan) {
            $browser->loginAs($this->siswaB)
                ->visit('/siswa/testimoni')
                ->assertDontSee($ulasan);

            $browser->loginAs($this->admin)
                ->visit('/admin/testimoni')
                ->assertSee('Moderasi Testimoni & Umpan Balik')
                ->assertSee($ulasan)
                ->waitForReload(fn (Browser $b) => $b->press('Setujui'))
                ->assertSee('Status testimoni berhasil diubah menjadi disetujui.');

            $browser->loginAs($this->pengajar)
                ->visit('/pengajar/testimoni')
                ->assertSee($ulasan);

            $browser->loginAs($this->siswaB)
                ->visit('/siswa/testimoni')
                ->assertSee($ulasan);
        });
    }

    public function test_admin_dapat_memfilter_menolak_dan_menghapus_testimoni(): void
    {
        $ulasanDisetujui = 'Ulasan bintang lima yang layak tayang di halaman utama.';
        $ulasanMenunggu = 'Ulasan bintang dua yang perlu ditinjau terlebih dahulu.';

        $this->buatTestimoni($this->siswaA, [
            'ulasan'          => $ulasanDisetujui,
            'rating'          => 5,
            'status_moderasi' => 'disetujui',
            'tayang_pada'     => now(),
        ]);

        $this->buatTestimoni($this->siswaB, [
            'ulasan'          => $ulasanMenunggu,
            'rating'          => 2,
            'status_moderasi' => 'menunggu',
        ]);

        $this->browse(function (Browser $browser) use ($ulasanDisetujui, $ulasanMenunggu) {
            $browser->loginAs($this->admin)
                ->visit('/admin/testimoni')
                ->waitForReload(function (Browser $b) {
                    $b->within('form[action$="/admin/testimoni"]', function (Browser $form) {
                        $form->select('status', 'menunggu')
                            ->press('Filter');
                    });
                })
                ->assertSee($ulasanMenunggu)
                ->assertDontSee($ulasanDisetujui)
                ->waitForReload(fn (Browser $b) => $b->clickLink('Reset'))
                ->assertSee($ulasanDisetujui)
                ->assertSee($ulasanMenunggu)
                ->waitForReload(fn (Browser $b) => $b->press('Tolak'))
                ->assertSee('Status testimoni berhasil diubah menjadi ditolak.')
                ->waitForReload(fn (Browser $b) => $b->press('Hapus Permanen')->acceptDialog())
                ->assertSee('Testimoni berhasil dihapus.')
                ->assertDontSee($ulasanMenunggu);
        });
    }

    public function test_siswa_diblokir_saat_mengakses_halaman_moderasi_admin(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->siswaA)
                ->visit('/admin/testimoni')
                ->assertSee('403');
        });
    }
}
