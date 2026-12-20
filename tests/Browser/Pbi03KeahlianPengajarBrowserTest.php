<?php

namespace Tests\Browser;

use App\Models\JenjangPendidikan;
use App\Models\KeahlianPengajar;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajar;
use App\Models\Pengguna;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Sprint 2 - PBI-03 (BA-12): Manajemen Keahlian Pengajar.
 * Pengujian UI melalui Chrome dan verifikasi hasil penyimpanan.
 * Jalankan hanya dengan database SQLite sementara untuk Dusk.
 */
class Pbi03KeahlianPengajarBrowserTest extends DuskTestCase
{
    private const PAGE = '/admin/keahlian';

    /**
     * Reset database sementara tanpa rollback.
     * Cegah pengujian berjalan pada database selain file Dusk sementara.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $path = (string) getenv('DB_DATABASE');
        $connection = DB::connection();
        $actual = (string) $connection->getDatabaseName();
        $temp = realpath(sys_get_temp_dir());

        if (
            ! app()->environment('testing')
            || $connection->getDriverName() !== 'sqlite'
            || ! is_file($path)
            || ! preg_match('/^belajaryuk-dusk-[a-f0-9-]+\.sqlite$/i', basename($path))
            || $temp === false
            || realpath(dirname($path)) !== $temp
            || realpath($actual) !== realpath($path)
            || rtrim((string) config('app.url'), '/') !== 'http://127.0.0.1:8001'
            || config('session.driver') !== 'file'
        ) {
            throw new \RuntimeException(
                'Pengujian dibatalkan: aktifkan database SQLite Dusk sementara, APP_ENV=testing, '
                .'SESSION_DRIVER=file, dan APP_URL=http://127.0.0.1:8001 terlebih dahulu.'
            );
        }

        $exitCode = Artisan::call('migrate:fresh');

        if ($exitCode !== 0) {
            throw new \RuntimeException(Artisan::output());
        }
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function keahlian(array $override = []): KeahlianPengajar
    {
        return KeahlianPengajar::create(array_merge([
            'kode' => 'DUSK-MTK',
            'nama_bidang' => 'Matematika Dusk',
            'deskripsi' => 'Keahlian untuk pengujian browser',
        ], $override));
    }

    private function pengajar(string $nama = 'Pengajar Dusk Satu'): Pengajar
    {
        $pengguna = Pengguna::create([
            'nama' => $nama,
            'email' => fake()->unique()->safeEmail(),
            'kata_sandi' => Hash::make('password'),
            'peran' => 'pengajar',
        ]);

        return Pengajar::create([
            'id_pengguna' => $pengguna->id_pengguna,
            'nidn' => fake()->unique()->numerify('##########'),
            'biografi' => 'Pengajar untuk pengujian browser',
            'pendidikan_terakhir' => 'S1',
        ]);
    }

    private function buatKelasAktif(Pengajar $pengajar): void
    {
        $jenjang = JenjangPendidikan::create(['nama' => 'SMA', 'urutan' => 3]);
        $mapel = MataPelajaran::create([
            'kode' => 'MTK',
            'nama' => 'Matematika',
            'id_jenjang' => $jenjang->id_jenjang,
        ]);

        Kelas::create([
            'nama' => 'Kelas Testing',
            'id_mapel' => $mapel->id_mapel,
            'id_pengajar' => $pengajar->id_pengajar,
            'tahun_ajaran' => '2026/2027',
            'kuota' => 30,
            'status_aktif' => true,
        ]);
    }

    private function buatBimbinganAktif(Pengajar $pengajar, string $status): void
    {
        $jenjang = JenjangPendidikan::create(['nama' => 'SMA', 'urutan' => 3]);
        $pengguna = Pengguna::create([
            'nama' => 'Siswa Testing Dusk',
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

    /**
     * Pilih form berdasarkan action dan method agar tidak salah memilih
     * input nama yang sama pada form tambah, edit, filter, dan penautan.
     */
    private function form(string $route, array $parameters = [], string $method = 'POST'): string
    {
        return 'form[method="'.$method.'"][action="'.route($route, $parameters).'"]';
    }

    private function bukaHalaman(Browser $browser, User $admin): void
    {
        $browser->loginAs($admin)
            ->visit(self::PAGE)
            ->waitForText('Manajemen Keahlian Pengajar')
            ->assertPathIs(self::PAGE);
    }

    private function submit(Browser $browser, string $form, bool $confirm = false): void
    {
        $browser->waitForReload(function (Browser $browser) use ($form, $confirm) {
            $browser->click($form.' button[type="submit"]');

            if ($confirm) {
                $browser->waitForDialog()->acceptDialog();
            }
        })->assertPathIs(self::PAGE)
            ->assertSee('Manajemen Keahlian Pengajar');
    }

    private function isiFormTambah(Browser $browser, array $data): void
    {
        $browser->with($this->form('admin.keahlian.store'), function (Browser $form) use ($data) {
            $form->type('kode', $data['kode'])
                ->type('nama_bidang', $data['nama_bidang'])
                ->type('deskripsi', $data['deskripsi'] ?? '');
        });
    }

    private function formHapus(KeahlianPengajar $keahlian): string
    {
        return $this->form('admin.keahlian.destroy', [$keahlian->id_keahlian])
            .':has(input[name="_method"][value="DELETE"])';
    }

    private function formLepas(Pengajar $pengajar, KeahlianPengajar $keahlian): string
    {
        return $this->form('admin.keahlian.detach', [
            $pengajar->id_pengajar,
            $keahlian->id_keahlian,
        ]);
    }

    // AC-01: Penambahan dan validasi keahlian.

    public function test_admin_dapat_menambahkan_keahlian(): void
    {
        $admin = $this->admin();
        $data = [
            'kode' => 'DUSK-MTK',
            'nama_bidang' => 'Matematika Dusk',
            'deskripsi' => 'Keahlian matematika',
        ];

        $this->browse(function (Browser $browser) use ($admin, $data) {
            $this->bukaHalaman($browser, $admin);
            $this->isiFormTambah($browser, $data);
            $this->submit($browser, $this->form('admin.keahlian.store'));
            $browser->assertSeeIn('table tbody', $data['kode'])
                ->assertSeeIn('table tbody', $data['nama_bidang'])
                ->assertSeeIn('table tbody', $data['deskripsi'])
                ->screenshot('PBI03-01-tambah-keahlian');
        });

        $this->assertDatabaseHas('keahlian_pengajar', $data);
    }

    public function test_kode_keahlian_duplikat_ditolak(): void
    {
        $admin = $this->admin();
        $keahlian = $this->keahlian();

        $this->browse(function (Browser $browser) use ($admin, $keahlian) {
            $this->bukaHalaman($browser, $admin);
            $this->isiFormTambah($browser, [
                'kode' => $keahlian->kode,
                'nama_bidang' => 'Keahlian Duplikat Dusk',
                'deskripsi' => 'Uji penolakan kode duplikat',
            ]);
            $this->submit($browser, $this->form('admin.keahlian.store'));
            $browser->assertSeeIn('table tbody', $keahlian->nama_bidang)
                ->assertDontSeeIn('table tbody', 'Keahlian Duplikat Dusk')
                ->screenshot('PBI03-02-kode-duplikat');
        });

        $this->assertDatabaseCount('keahlian_pengajar', 1);
        $this->assertDatabaseMissing('keahlian_pengajar', [
            'nama_bidang' => 'Keahlian Duplikat Dusk',
        ]);
    }

    public function test_kode_dan_nama_bidang_wajib_diisi(): void
    {
        $admin = $this->admin();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->bukaHalaman($browser, $admin);
            $form = $this->form('admin.keahlian.store');

            // Form memiliki validasi required bawaan HTML.
            $browser->click($form.' button[type="submit"]')
                ->assertPathIs(self::PAGE)
                ->assertScript(
                    'document.querySelector('.json_encode($form.' input[name="kode"]').').validity.valueMissing',
                    true
                )
                ->assertScript(
                    'document.querySelector('.json_encode($form.' input[name="nama_bidang"]').').validity.valueMissing',
                    true
                )
                ->screenshot('PBI03-03-kolom-wajib');
        });

        $this->assertDatabaseCount('keahlian_pengajar', 0);
    }

    // AC-02: Penautan beberapa keahlian.

    public function test_admin_dapat_menautkan_beberapa_keahlian(): void
    {
        $admin = $this->admin();
        $pengajar = $this->pengajar();
        $pertama = $this->keahlian();
        $kedua = $this->keahlian([
            'kode' => 'DUSK-FIS',
            'nama_bidang' => 'Fisika Dusk',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $pengajar, $pertama, $kedua) {
            $this->bukaHalaman($browser, $admin);
            $form = $this->form('admin.keahlian.attach', [$pengajar->id_pengajar]);

            $browser->with($form, function (Browser $form) use ($pertama, $kedua) {
                $form->select('id_keahlian[]', [
                    (string) $pertama->id_keahlian,
                    (string) $kedua->id_keahlian,
                ]);
            });
            $this->submit($browser, $form);

            $browser->assertSeeIn($this->formLepas($pengajar, $pertama), $pertama->nama_bidang)
                ->assertSeeIn($this->formLepas($pengajar, $kedua), $kedua->nama_bidang)
                ->screenshot('PBI03-04-tautkan-keahlian');
        });

        foreach ([$pertama, $kedua] as $keahlian) {
            $this->assertDatabaseHas('pengajar_keahlian', [
                'id_pengajar' => $pengajar->id_pengajar,
                'id_keahlian' => $keahlian->id_keahlian,
            ]);
        }
    }

    // AC-03: Daftar, jumlah pengajar, dan filter.

    public function test_admin_dapat_memfilter_pengajar_berdasarkan_keahlian(): void
    {
        $admin = $this->admin();
        $keahlian = $this->keahlian();
        $pertama = $this->pengajar('Pengajar Filter Cocok Dusk');
        $kedua = $this->pengajar('Pengajar Filter Tidak Cocok Dusk');
        $pertama->keahlian()->attach($keahlian->id_keahlian);

        $this->browse(function (Browser $browser) use ($admin, $keahlian, $pertama, $kedua) {
            $this->bukaHalaman($browser, $admin);
            $browser->assertSee($pertama->pengguna->nama)
                ->assertSee($kedua->pengguna->nama)
                ->assertSeeIn('table tbody', '1 Pengajar');

            $form = $this->form('admin.keahlian.index', [], 'GET');
            $browser->with($form, function (Browser $form) use ($keahlian) {
                $form->select('keahlian', (string) $keahlian->id_keahlian);
            });
            $this->submit($browser, $form);

            $browser->assertSee($pertama->pengguna->nama)
                ->assertDontSee($kedua->pengguna->nama)
                ->screenshot('PBI03-05-filter-keahlian');
        });
    }

    // AC-04: Perubahan data dan pelepasan tautan.

    public function test_admin_dapat_mengubah_keahlian(): void
    {
        $admin = $this->admin();
        $keahlian = $this->keahlian();
        $data = [
            'kode' => 'DUSK-MTK-02',
            'nama_bidang' => 'Matematika Lanjutan Dusk',
            'deskripsi' => 'Deskripsi setelah diubah',
        ];

        $this->browse(function (Browser $browser) use ($admin, $keahlian, $data) {
            $this->bukaHalaman($browser, $admin);
            $action = $this->form('admin.keahlian.update', [$keahlian->id_keahlian]);
            $form = 'details '.$action;

            $browser->click('details:has('.$action.') summary');
            $browser->with($form, function (Browser $form) use ($data) {
                $form->type('kode', $data['kode'])
                    ->type('nama_bidang', $data['nama_bidang'])
                    ->type('deskripsi', $data['deskripsi']);
            });
            $this->submit($browser, $form);

            $browser->assertSeeIn('table tbody', $data['kode'])
                ->assertSeeIn('table tbody', $data['nama_bidang'])
                ->assertSeeIn('table tbody', $data['deskripsi'])
                ->screenshot('PBI03-06-ubah-keahlian');
        });

        $this->assertDatabaseHas('keahlian_pengajar', [
            'id_keahlian' => $keahlian->id_keahlian,
        ] + $data);
    }

    public function test_admin_dapat_melepas_tautan_keahlian(): void
    {
        $admin = $this->admin();
        $pengajar = $this->pengajar();
        $keahlian = $this->keahlian();
        $pengajar->keahlian()->attach($keahlian->id_keahlian);

        $this->browse(function (Browser $browser) use ($admin, $pengajar, $keahlian) {
            $this->bukaHalaman($browser, $admin);
            $form = $this->formLepas($pengajar, $keahlian);
            $browser->assertSeeIn($form, $keahlian->nama_bidang);
            $this->submit($browser, $form, true);
            $browser->assertMissing($form)
                ->assertSee('Belum memiliki keahlian.')
                ->screenshot('PBI03-07-lepas-tautan');
        });

        $this->assertDatabaseMissing('pengajar_keahlian', [
            'id_pengajar' => $pengajar->id_pengajar,
            'id_keahlian' => $keahlian->id_keahlian,
        ]);
    }

    // AC-05: Penghapusan dan perlindungan dependensi.

    public function test_admin_dapat_menghapus_keahlian_tidak_digunakan(): void
    {
        $admin = $this->admin();
        $keahlian = $this->keahlian();

        $this->browse(function (Browser $browser) use ($admin, $keahlian) {
            $this->bukaHalaman($browser, $admin);
            $browser->assertSeeIn('table tbody', $keahlian->nama_bidang);
            $this->submit($browser, $this->formHapus($keahlian), true);
            $browser->assertDontSeeIn('table tbody', $keahlian->nama_bidang)
                ->assertSee('Belum ada data keahlian.')
                ->screenshot('PBI03-08-hapus-keahlian');
        });

        $this->assertDatabaseMissing('keahlian_pengajar', [
            'id_keahlian' => $keahlian->id_keahlian,
        ]);
    }

    public function test_penghapusan_keahlian_ditolak_jika_ada_kelas_aktif(): void
    {
        $this->ujiPerlindungan('kelas', true);
    }

    public function test_pelepasan_keahlian_ditolak_jika_ada_kelas_aktif(): void
    {
        $this->ujiPerlindungan('kelas', false);
    }

    public function test_penghapusan_keahlian_ditolak_jika_ada_bimbingan_aktif(): void
    {
        $this->ujiPerlindungan('bimbingan', true);
    }

    public function test_pelepasan_keahlian_ditolak_jika_ada_bimbingan_aktif(): void
    {
        $this->ujiPerlindungan('bimbingan', false);
    }

    private function ujiPerlindungan(string $dependensi, bool $hapus): void
    {
        $admin = $this->admin();
        $pengajar = $this->pengajar();
        $keahlian = $this->keahlian();
        $pengajar->keahlian()->attach($keahlian->id_keahlian);

        if ($dependensi === 'kelas') {
            $this->buatKelasAktif($pengajar);
        } else {
            $this->buatBimbinganAktif($pengajar, $hapus ? 'disetujui' : 'menunggu');
        }

        $this->browse(function (Browser $browser) use ($admin, $pengajar, $keahlian, $hapus, $dependensi) {
            $this->bukaHalaman($browser, $admin);
            $form = $hapus
                ? $this->formHapus($keahlian)
                : $this->formLepas($pengajar, $keahlian);

            $browser->assertSeeIn('table tbody', $keahlian->nama_bidang);
            $this->submit($browser, $form, true);
            $browser->assertSeeIn('table tbody', $keahlian->nama_bidang)
                ->assertSeeIn($this->formLepas($pengajar, $keahlian), $keahlian->nama_bidang)
                ->screenshot('PBI03-tolak-'.($hapus ? 'hapus' : 'lepas').'-'.$dependensi);
        });

        $this->assertDatabaseHas('keahlian_pengajar', [
            'id_keahlian' => $keahlian->id_keahlian,
        ]);
        $this->assertDatabaseHas('pengajar_keahlian', [
            'id_pengajar' => $pengajar->id_pengajar,
            'id_keahlian' => $keahlian->id_keahlian,
        ]);
    }
}
