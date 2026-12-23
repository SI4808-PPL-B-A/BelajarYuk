<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Memastikan setiap endpoint CRUD setiap PBI dapat dijangkau dari ketiga sudut pandang.
 */
class SemuaPbiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function akun(string $peran): Pengguna
    {
        return Pengguna::where('peran', $peran)->firstOrFail();
    }

    /**
     * Setiap peran memanggil GET daftar, GET detail, dan (bila berhak) GET formulir,
     * sehingga error 500 pada satu modul terlihat jelas.
     */
    public function test_setiap_modul_dapat_dibaca_tanpa_error(): void
    {
        foreach (config('resources') as $kunci => $r) {
            $this->modulDapatDibaca($kunci, $r['slug']);
        }
    }

    protected function modulDapatDibaca(string $kunci, string $slug): void
    {
        foreach (['admin', 'pengajar', 'siswa'] as $peran) {
            $user = $this->akun($peran);
            $res = config("resources.{$kunci}");
            $bolehBaca = in_array($peran, $res['read'], true);

            $daftar = $this->actingAs($user)->get("/{$slug}");
            $status = $daftar->getStatusCode();

            if (! $bolehBaca) {
                $this->assertContains($status, [403, 302], "{$kunci} {$peran} seharusnya ditolak, dapat {$status}");
                continue;
            }

            $this->assertSame(200, $status, "{$kunci} {$peran} gagal pada GET daftar");

            // Ambil baris dari daftar yang benar-benar terlihat oleh peran ini,
            // karena sebagian modul dibatasi kepemilikannya (key "own").
            preg_match('#href="/'.preg_quote($slug, '#').'/(\d+)"#', $daftar->getContent(), $m);
            $id = $m[1] ?? null;
            if (! $id) {
                continue;
            }

            $detail = $this->actingAs($user)->get("/{$slug}/{$id}");
            $this->assertSame(200, $detail->getStatusCode(), "{$kunci} {$peran} gagal pada GET detail");

            $bolehTulis = in_array($peran, $res['manage'], true) && ! ($res['read_only'] ?? false);
            $form = $this->actingAs($user)->get("/{$slug}/{$id}/ubah");
            $this->assertSame($bolehTulis ? 200 : 403, $form->getStatusCode(), "{$kunci} {$peran} salah hak pada GET formulir");
        }
    }

    public function test_siklus_penuh_crud_pada_satu_modul(): void
    {
        $admin = $this->akun('admin');

        $buat = $this->actingAs($admin)->post('/jenjang', [
            'nama' => 'Diploma', 'deskripsi' => 'Jenjang vokasi.', 'urutan' => 4,
        ]);
        $buat->assertRedirect()->assertSessionHas('sukses', 'Jenjang berhasil dibuat.');

        $id = \Illuminate\Support\Facades\DB::table('jenjang_pendidikan')
            ->where('nama', 'Diploma')->value('id_jenjang');
        $this->assertNotNull($id, 'POST tidak menyimpan baris');

        $this->actingAs($admin)->get("/jenjang/{$id}")->assertOk();

        $this->actingAs($admin)->put("/jenjang/{$id}", [
            'nama' => 'Diploma Terapan', 'deskripsi' => 'Diubah menyeluruh.', 'urutan' => 5,
        ])->assertRedirect()->assertSessionHas('sukses', 'Seluruh data berhasil diperbarui.');
        $this->assertSame('Diploma Terapan',
            \Illuminate\Support\Facades\DB::table('jenjang_pendidikan')->where('id_jenjang', $id)->value('nama'));

        $this->actingAs($admin)->patch("/jenjang/{$id}", ['urutan' => 9])
            ->assertRedirect()->assertSessionHas('sukses', 'Sebagian data berhasil diperbarui.');
        $baris = \Illuminate\Support\Facades\DB::table('jenjang_pendidikan')->where('id_jenjang', $id)->first();
        $this->assertEquals(9, $baris->urutan);
        $this->assertSame('Diploma Terapan', $baris->nama, 'PATCH tidak boleh mengubah kolom lain');

        $this->actingAs($admin)->delete("/jenjang/{$id}")
            ->assertRedirect()->assertSessionHas('sukses', 'Jenjang berhasil dihapus.');
        $this->assertNull(\Illuminate\Support\Facades\DB::table('jenjang_pendidikan')->where('id_jenjang', $id)->first());
    }

    public function test_hak_tulis_ditolak_bagai_peran_yang_bukan_pemilik_pbi(): void
    {
        $siswa = $this->akun('siswa');
        $pengajar = $this->akun('pengajar');

        $this->actingAs($siswa)->post('/jenjang', ['nama' => 'X', 'urutan' => 1])->assertForbidden();
        $this->actingAs($pengajar)->post('/jenjang', ['nama' => 'X', 'urutan' => 1])->assertForbidden();
        $this->actingAs($siswa)->get('/audit')->assertForbidden();
    }

    public function test_pivot_menautkan_dan_melepas_serta_penjaga_penghapusan(): void
    {
        $admin = $this->akun('admin');
        $kelas = \App\Models\Kelas::firstOrFail();
        $siswa = \App\Models\Siswa::firstOrFail();

        \Illuminate\Support\Facades\DB::table('anggota_kelas')
            ->where(['id_kelas' => $kelas->id_kelas, 'id_siswa' => $siswa->id_siswa])->delete();

        $this->actingAs($admin)->post("/kelas/{$kelas->id_kelas}/tautan",
            ['target' => $siswa->id_siswa])->assertRedirect();
        $this->assertTrue(\Illuminate\Support\Facades\DB::table('anggota_kelas')
            ->where(['id_kelas' => $kelas->id_kelas, 'id_siswa' => $siswa->id_siswa])->exists(),
            'POST tautan tidak menyimpan baris pivot');

        // PBI-04: jenjang yang masih dipakai siswa/mapel tidak boleh dihapus.
        $jenjang = \App\Models\JenjangPendidikan::firstOrFail();
        $this->actingAs($admin)->delete("/jenjang/{$jenjang->id_jenjang}")->assertRedirect();
        $this->assertNotNull(\App\Models\JenjangPendidikan::find($jenjang->id_jenjang),
            'Penghapusan seharusnya ditolak karena masih dipakai');

        $this->actingAs($admin)->delete("/kelas/{$kelas->id_kelas}/tautan",
            ['target' => $siswa->id_siswa])->assertRedirect();
        $this->assertFalse(\Illuminate\Support\Facades\DB::table('anggota_kelas')
            ->where(['id_kelas' => $kelas->id_kelas, 'id_siswa' => $siswa->id_siswa])->exists(),
            'DELETE tautan tidak melepas baris pivot');
    }

    public function test_entri_anak_dapat_dibuat_dan_dihapus(): void
    {
        $siswa = $this->akun('siswa');
        $topik = \App\Models\TopikDiskusi::firstOrFail();
        $sebelum = $topik->balasan()->count();

        $this->actingAs($siswa)->post("/forum/{$topik->id_topik_diskusi}/anak", [
            'isi' => 'Balasan otomatis dari pengujian.',
            'diterima_sebagai_jawaban_utama' => '0',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $balasan = \App\Models\BalasanDiskusi::where('id_topik_diskusi', $topik->id_topik_diskusi)
            ->where('isi', 'Balasan otomatis dari pengujian.')->first();
        $this->assertNotNull($balasan, 'POST balasan tidak tersimpan');
        $this->assertSame($sebelum + 1, $topik->balasan()->count());
        $this->assertSame($siswa->id_pengguna, (int) $balasan->id_penulis, 'Penulis tidak diisi otomatis');

        // PATCH menandai jawaban utama.
        $this->actingAs($siswa)->patch("/forum/{$topik->id_topik_diskusi}/anak/{$balasan->id_balasan}", [
            'isi' => $balasan->isi,
            'diterima_sebagai_jawaban_utama' => '1',
        ])->assertRedirect();
        $this->assertTrue((bool) $balasan->fresh()->diterima_sebagai_jawaban_utama);

        // Penulis sendiri boleh menghapus; pengguna lain tidak.
        $this->actingAs($this->akun('pengajar'))
            ->delete("/forum/{$topik->id_topik_diskusi}/anak/{$balasan->id_balasan}")->assertForbidden();
        $this->actingAs($siswa)
            ->delete("/forum/{$topik->id_topik_diskusi}/anak/{$balasan->id_balasan}")->assertRedirect();
        $this->assertNull($balasan->fresh());
    }

    public function test_cakupan_baris_mengisi_daftar_setiap_peran(): void
    {
        $pengajar = Pengguna::where('email', 'sari@belajaryuk.test')->firstOrFail();
        foreach (['kelas', 'materi', 'tugas', 'absensi', 'notifikasi'] as $slug) {
            $this->assertGreaterThan(
                0,
                $this->actingAs($pengajar)->get('/'.$slug)->assertOk()->viewData('rows')->total(),
                "Daftar {$slug} kosong untuk pengajar"
            );
        }

        $siswa = $this->akun('siswa');
        foreach (['kelas', 'materi', 'tugas', 'absensi', 'notifikasi'] as $slug) {
            $this->assertGreaterThan(
                0,
                $this->actingAs($siswa)->get('/'.$slug)->assertOk()->viewData('rows')->total(),
                "Daftar {$slug} kosong untuk siswa"
            );
        }

        $this->assertGreaterThan(
            0,
            $this->actingAs($this->akun('admin'))->get('/notifikasi')->assertOk()->viewData('rows')->total(),
            'Daftar notifikasi kosong untuk admin'
        );
    }

    public function test_data_siswa_terbatas_hanya_miliknya(): void
    {
        $siswa = $this->akun('siswa');
        $punyaSaya = $siswa->siswa->id_siswa;
        $milikOrangLain = \App\Models\Siswa::where('id_siswa', '!=', $punyaSaya)->value('id_siswa');

        $this->actingAs($siswa)->get('/absensi')->assertOk();

        $idOrangLain = \App\Models\Absensi::where('id_siswa', $milikOrangLain)->value('id_absensi');
        $this->assertNotNull($idOrangLain, 'Data contoh tidak lengkap');
        $this->actingAs($siswa)->get('/absensi/'.$idOrangLain)->assertNotFound();

        $idSaya = \App\Models\Absensi::where('id_siswa', $punyaSaya)->value('id_absensi');
        if ($idSaya) {
            $this->actingAs($siswa)->get('/absensi/'.$idSaya)->assertOk();
        }
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/kelas')->assertRedirect('/masuk');
        $this->get('/beranda')->assertRedirect('/masuk');
    }

    public function test_masuk_lewat_formulir_dan_keluar_memutus_sesi(): void    {
        foreach (['admin', 'pengajar', 'siswa'] as $peran) {
            $akun = $this->akun($peran);
            $this->post('/masuk', [
                'email' => $akun->email,
                'kata_sandi' => 'password',
            ])->assertRedirect('/beranda');
            $this->assertAuthenticatedAs($akun);
            $this->get('/beranda')->assertOk();

            $this->post('/keluar')->assertRedirect('/masuk');
            $this->assertGuest();
        }

        $this->from('/masuk')->post('/masuk', [
            'email' => 'admin@belajaryuk.test',
            'kata_sandi' => 'salah',
        ])->assertRedirect('/masuk')->assertSessionHas('gagal');
        $this->assertGuest();
    }

    public function test_tampilan_beranda_berbeda_per_peran(): void
    {
        $isi = [];
        foreach (['admin', 'pengajar', 'siswa'] as $peran) {
            $resp = $this->actingAs($this->akun($peran))->get('/beranda')->assertOk();
            $isi[$peran] = $resp->getContent();
            $this->assertStringContainsString('peran-'.$peran, $isi[$peran]);
            $this->assertStringContainsString('Logo BelajarYuk', $isi[$peran]);
        }

        $this->assertStringContainsString('Pusat Kendali Admin', $isi['admin']);
        $this->assertStringContainsString('Ruang Kerja Pengajar', $isi['pengajar']);
        $this->assertStringContainsString('Belajar Saya', $isi['siswa']);
        $this->assertStringNotContainsString('Jejak audit terbaru', $isi['siswa']);
        $this->assertStringNotContainsString('Tugas yang belum Anda kumpulkan', $isi['admin']);
    }

    public function test_pivot_resource_controller_dan_penghapusan_anak_oleh_admin(): void
    {
        $admin = $this->akun('admin');
        $siswa = $this->akun('siswa');
        $kelas = \App\Models\Kelas::firstOrFail();
        $profilSiswa = \App\Models\Siswa::firstOrFail();

        \Illuminate\Support\Facades\DB::table('anggota_kelas')
            ->where(['id_kelas' => $kelas->id_kelas, 'id_siswa' => $profilSiswa->id_siswa])
            ->delete();

        $buatRequestPivot = function (string $method, array $payload) {
            $req = \Illuminate\Http\Request::create('/kelas/tautan', $method, $payload);
            $route = (new \Illuminate\Routing\Route([$method], '/kelas/{id}/tautan', []))->bind($req);
            $route->setParameter('pbi', 'PBI-06');
            $req->setRouteResolver(fn () => $route);

            return $req;
        };

        $this->actingAs($admin);
        $controller = app(\App\Http\Controllers\ResourceController::class);

        $controller->attach($buatRequestPivot('POST', ['target' => $profilSiswa->id_siswa]), $kelas->id_kelas);
        $this->assertDatabaseHas('anggota_kelas', [
            'id_kelas' => $kelas->id_kelas,
            'id_siswa' => $profilSiswa->id_siswa,
        ]);

        $duplikatResp = $controller->attach($buatRequestPivot('POST', ['target' => $profilSiswa->id_siswa]), $kelas->id_kelas);
        $this->assertTrue($duplikatResp->getSession()->has('gagal'));

        $controller->detach($buatRequestPivot('DELETE', ['target' => $profilSiswa->id_siswa]), $kelas->id_kelas);
        $this->assertDatabaseMissing('anggota_kelas', [
            'id_kelas' => $kelas->id_kelas,
            'id_siswa' => $profilSiswa->id_siswa,
        ]);

        // Admin tetap berhak menghapus balasan diskusi milik pengguna lain.
        $topik = \App\Models\TopikDiskusi::firstOrFail();
        $balasan = \App\Models\BalasanDiskusi::create([
            'id_topik_diskusi' => $topik->id_topik_diskusi,
            'id_penulis' => $siswa->id_pengguna,
            'isi' => 'Balasan untuk uji moderasi admin.',
            'diterima_sebagai_jawaban_utama' => false,
            'dibuat_pada' => now(),
        ]);

        $this->actingAs($admin)
            ->delete("/forum/{$topik->id_topik_diskusi}/anak/{$balasan->id_balasan}")
            ->assertRedirect();
        $this->assertNull($balasan->fresh());
    }
}
