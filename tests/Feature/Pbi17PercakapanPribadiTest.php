<?php

namespace Tests\Feature;

use App\Models\Pengajar;
use App\Models\Pengguna;
use App\Models\PercakapanPribadi;
use App\Models\PesanPribadi;
use App\Models\Siswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi17PercakapanPribadiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_siswa_dan_pengajar_bisa_membuka_daftar_percakapan(): void
    {
        $siswa = Pengguna::where('peran', 'siswa')->firstOrFail();
        $pengajar = Pengguna::where('peran', 'pengajar')->firstOrFail();

        $this->actingAs($siswa)->get('/percakapan')->assertOk();
        $this->actingAs($pengajar)->get('/percakapan')->assertOk();
    }

    public function test_siswa_bisa_membuat_percakapan_dan_mengirim_pesan_pribadi(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();

        $this->actingAs($siswaUser)->post('/percakapan', [
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $percakapan = PercakapanPribadi::orderByDesc('id_percakapan')->firstOrFail();

        $this->actingAs($siswaUser)->post("/percakapan/{$percakapan->id_percakapan}/anak", [
            'isi' => 'Halo Pak, saya ingin konsultasi materi bab 2.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pesan_pribadi', [
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengguna_pengirim' => $siswaUser->id_pengguna,
            'isi' => 'Halo Pak, saya ingin konsultasi materi bab 2.',
        ]);
    }

    public function test_peserta_bisa_membuka_ruang_chat_dan_otomatis_menandai_dibaca(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();
        $pengajarUser = Pengguna::findOrFail($pengajar->id_pengguna);

        $percakapan = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now(),
        ]);

        $pesan = PesanPribadi::create([
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengguna_pengirim' => $siswaUser->id_pengguna,
            'isi' => 'Permisi, boleh tanya tugas?',
            'waktu_kirim' => now(),
        ]);

        $this->assertNull($pesan->dibaca_pada);

        $this->actingAs($pengajarUser)
            ->get("/percakapan/{$percakapan->id_percakapan}")
            ->assertOk()
            ->assertSee('Permisi, boleh tanya tugas?');

        $this->assertNotNull($pesan->fresh()->dibaca_pada);
    }

    public function test_siswa_lain_tidak_bisa_membuka_percakapan_pribadi_orang_lain(): void
    {
        $daftarSiswa = Pengguna::where('peran', 'siswa')->take(2)->get();
        $this->assertGreaterThanOrEqual(2, $daftarSiswa->count(), 'Seeder harus menyediakan minimal 2 siswa.');

        $siswaPemilik = $daftarSiswa[0];
        $siswaLain = $daftarSiswa[1];
        $siswaModel = Siswa::where('id_pengguna', $siswaPemilik->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();

        $percakapan = PercakapanPribadi::create([
            'id_siswa' => $siswaModel->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now(),
        ]);

        $response = $this->actingAs($siswaLain)->get("/percakapan/{$percakapan->id_percakapan}");
        $this->assertContains($response->getStatusCode(), [403, 404]);
    }

    public function test_peserta_bisa_menutup_percakapan_dan_menghapus_pesan(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();

        $percakapan = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now(),
        ]);

        $pesan = PesanPribadi::create([
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengguna_pengirim' => $siswaUser->id_pengguna,
            'isi' => 'Pesan uji yang akan dihapus.',
            'waktu_kirim' => now(),
        ]);

        $this->actingAs($siswaUser)
            ->patch("/percakapan/{$percakapan->id_percakapan}", ['status' => 'tertutup'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('percakapan_pribadi', [
            'id_percakapan' => $percakapan->id_percakapan,
            'status' => 'tertutup',
        ]);

        $this->actingAs($siswaUser)
            ->delete("/percakapan/{$percakapan->id_percakapan}/anak/{$pesan->getKey()}")
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('pesan_pribadi', [
            $pesan->getKeyName() => $pesan->getKey(),
        ]);
    }

    public function test_pengajar_tidak_bisa_membuat_percakapan_baru(): void
    {
        $pengajar = Pengajar::firstOrFail();
        $pengajarUser = Pengguna::findOrFail($pengajar->id_pengguna);
        $siswa = Siswa::firstOrFail();

        $this->actingAs($pengajarUser)
            ->get(route('percakapan.create'))
            ->assertForbidden();

        $this->actingAs($pengajarUser)
            ->post('/percakapan', [
                'id_siswa' => $siswa->id_siswa,
                'id_pengajar' => $pengajar->id_pengajar,
                'status' => 'terbuka',
            ])
            ->assertForbidden();
    }

    public function test_tidak_bisa_mengirim_pesan_pada_percakapan_tertutup(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();

        $percakapan = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'tertutup',
            'terbuka_pada' => now(),
        ]);

        $this->actingAs($siswaUser)
            ->post("/percakapan/{$percakapan->id_percakapan}/anak", [
                'isi' => 'Pesan yang seharusnya ditolak saat tertutup.',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('pesan_pribadi', [
            'id_percakapan' => $percakapan->id_percakapan,
            'isi' => 'Pesan yang seharusnya ditolak saat tertutup.',
        ]);
    }

    public function test_pengirim_pesan_selalu_menggunakan_akun_login_bukan_dari_request(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();
        $pengajarUser = Pengguna::findOrFail($pengajar->id_pengguna);

        $percakapan = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now(),
        ]);

        $this->actingAs($siswaUser)
            ->post("/percakapan/{$percakapan->id_percakapan}/anak", [
                'isi' => 'Pesan uji anti spoofing identitas.',
                'id_pengguna_pengirim' => $pengajarUser->id_pengguna,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pesan_pribadi', [
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengguna_pengirim' => $siswaUser->id_pengguna,
            'isi' => 'Pesan uji anti spoofing identitas.',
        ]);

        $this->assertDatabaseMissing('pesan_pribadi', [
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengguna_pengirim' => $pengajarUser->id_pengguna,
            'isi' => 'Pesan uji anti spoofing identitas.',
        ]);
    }

    public function test_pengajar_bukan_peserta_tidak_bisa_mengakses_percakapan(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $daftarPengajar = Pengajar::take(2)->get();
        $pengajarPeserta = $daftarPengajar[0];

        if ($daftarPengajar->count() >= 2) {
            $pengajarLainUser = Pengguna::findOrFail($daftarPengajar[1]->id_pengguna);
        } else {
            $pengajarLainUser = Pengguna::create([
                'nama' => 'Pengajar Non Peserta',
                'email' => 'pengajar.nonpeserta@belajaryuk.com',
                'kata_sandi' => bcrypt('password'),
                'peran' => 'pengajar',
            ]);
            Pengajar::create([
                'id_pengguna' => $pengajarLainUser->id_pengguna,
                'nidn' => '199901010099',
                'pendidikan_terakhir' => 'S1 Pendidikan',
            ]);
        }

        $percakapan = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajarPeserta->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now(),
        ]);

        $getRes = $this->actingAs($pengajarLainUser)->get("/percakapan/{$percakapan->id_percakapan}");
        $this->assertContains($getRes->getStatusCode(), [403, 404]);

        $postRes = $this->actingAs($pengajarLainUser)->post("/percakapan/{$percakapan->id_percakapan}/anak", [
            'isi' => 'Pesan dari pengajar non peserta.',
        ]);
        $this->assertContains($postRes->getStatusCode(), [403, 404]);
    }

    public function test_menghapus_percakapan_juga_menghapus_pesan_di_dalamnya(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();

        $percakapan = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now(),
        ]);

        PesanPribadi::create([
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengguna_pengirim' => $siswaUser->id_pengguna,
            'isi' => 'Pesan yang harus ikut terhapus.',
            'waktu_kirim' => now(),
        ]);

        $this->actingAs($siswaUser)
            ->delete("/percakapan/{$percakapan->id_percakapan}")
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('percakapan_pribadi', [
            'id_percakapan' => $percakapan->id_percakapan,
        ]);

        $this->assertDatabaseMissing('pesan_pribadi', [
            'id_percakapan' => $percakapan->id_percakapan,
        ]);
    }

    public function test_lawan_bicara_tidak_dapat_mengubah_pesan_milik_pengirim_lain(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();
        $pengajarUser = Pengguna::findOrFail($pengajar->id_pengguna);

        $percakapan = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now(),
        ]);

        $pesan = PesanPribadi::create([
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengguna_pengirim' => $siswaUser->id_pengguna,
            'isi' => 'Pesan asli dari siswa.',
            'waktu_kirim' => now(),
        ]);

        $this->actingAs($pengajarUser)
            ->patch("/percakapan/{$percakapan->id_percakapan}/anak/{$pesan->id_pesan}", [
                'isi' => 'Diubah paksa oleh lawan bicara.',
            ])
            ->assertStatus(403);

        $this->assertDatabaseHas('pesan_pribadi', [
            'id_pesan' => $pesan->id_pesan,
            'isi' => 'Pesan asli dari siswa.',
        ]);
    }

    public function test_pembaruan_pesan_tidak_dapat_mengubah_field_sistem_pengirim_dan_dibaca_pada(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();
        $pengajarUser = Pengguna::findOrFail($pengajar->id_pengguna);

        $percakapan = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now(),
        ]);

        $pesan = PesanPribadi::create([
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengguna_pengirim' => $siswaUser->id_pengguna,
            'isi' => 'Pesan awal siswa.',
            'waktu_kirim' => now(),
            'dibaca_pada' => null,
        ]);

        $this->actingAs($siswaUser)
            ->patch("/percakapan/{$percakapan->id_percakapan}/anak/{$pesan->id_pesan}", [
                'isi' => 'Pesan setelah diperbarui.',
                'id_pengguna_pengirim' => $pengajarUser->id_pengguna,
                'dibaca_pada' => now()->toDateTimeString(),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $pesan->refresh();
        $this->assertSame('Pesan setelah diperbarui.', $pesan->isi);
        $this->assertSame((int) $siswaUser->id_pengguna, (int) $pesan->id_pengguna_pengirim);
        $this->assertNull($pesan->dibaca_pada);
    }

    public function test_admin_diblokir_membuka_mengubah_menghapus_dan_mengekspor_percakapan_pribadi(): void
    {
        $admin = Pengguna::where('peran', 'admin')->firstOrFail();
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();

        $percakapan = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/percakapan')
            ->assertOk()
            ->assertSee('Percakapan pribadi bersifat rahasia');

        $this->actingAs($admin)->get('/percakapan/baru')->assertForbidden();
        $this->actingAs($admin)->post('/percakapan', ['id_pengajar' => $pengajar->id_pengajar])->assertForbidden();
        $this->actingAs($admin)->get("/percakapan/{$percakapan->id_percakapan}")->assertForbidden();
        $this->actingAs($admin)->patch("/percakapan/{$percakapan->id_percakapan}", ['status' => 'tertutup'])->assertForbidden();
        $this->actingAs($admin)->delete("/percakapan/{$percakapan->id_percakapan}")->assertForbidden();
        $this->actingAs($admin)->get("/percakapan/{$percakapan->id_percakapan}/ekspor-csv")->assertForbidden();
        $this->actingAs($admin)->post("/percakapan/{$percakapan->id_percakapan}/anak", ['isi' => 'Halo'])->assertForbidden();
        $this->actingAs($admin)->patch("/percakapan/{$percakapan->id_percakapan}/status-baca", ['aksi' => 'dibaca'])->assertForbidden();
    }

    public function test_pengguna_tidak_bisa_mengubah_atau_menghapus_pesan_lintas_percakapan_idor(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();

        $percakapanA = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now(),
        ]);
        $percakapanB = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now(),
        ]);

        $pesanDiB = PesanPribadi::create([
            'id_percakapan' => $percakapanB->id_percakapan,
            'id_pengguna_pengirim' => $siswaUser->id_pengguna,
            'isi' => 'Pesan rahasia di percakapan B',
            'waktu_kirim' => now(),
        ]);

        $this->actingAs($siswaUser)
            ->patch("/percakapan/{$percakapanA->id_percakapan}/anak/{$pesanDiB->id_pesan}", ['isi' => 'Diubah lintas chat'])
            ->assertNotFound();

        $this->actingAs($siswaUser)
            ->delete("/percakapan/{$percakapanA->id_percakapan}/anak/{$pesanDiB->id_pesan}")
            ->assertNotFound();

        $this->assertDatabaseHas('pesan_pribadi', [
            'id_pesan' => $pesanDiB->id_pesan,
            'isi' => 'Pesan rahasia di percakapan B',
        ]);
    }

    public function test_pengirim_bisa_menghapus_pesan_sendiri_yang_sudah_dibaca_dan_lawan_tidak_bisa_menghapus(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();
        $pengajarUser = Pengguna::findOrFail($pengajar->id_pengguna);

        $percakapan = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now(),
        ]);

        $pesan = PesanPribadi::create([
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengguna_pengirim' => $siswaUser->id_pengguna,
            'isi' => 'Pesan yang sudah dibaca pengajar',
            'waktu_kirim' => now()->subMinutes(5),
            'dibaca_pada' => now(),
        ]);

        // Lawan bicara dilarang menghapus pesan milik siswa
        $this->actingAs($pengajarUser)
            ->delete("/percakapan/{$percakapan->id_percakapan}/anak/{$pesan->id_pesan}")
            ->assertForbidden();

        $this->assertDatabaseHas('pesan_pribadi', ['id_pesan' => $pesan->id_pesan]);

        // Pemilik pesan tetap bisa menghapus pesan buatannya sendiri meski sudah dibaca
        $this->actingAs($siswaUser)
            ->delete("/percakapan/{$percakapan->id_percakapan}/anak/{$pesan->id_pesan}")
            ->assertRedirect();

        $this->assertDatabaseMissing('pesan_pribadi', ['id_pesan' => $pesan->id_pesan]);
    }

    public function test_peserta_bisa_toggle_status_belum_dibaca_dan_sudah_dibaca_dari_daftar(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();
        $pengajarUser = Pengguna::findOrFail($pengajar->id_pengguna);

        $percakapan = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now(),
        ]);

        $pesanLawan = PesanPribadi::create([
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengguna_pengirim' => $pengajarUser->id_pengguna,
            'isi' => 'Sudah jelas ya materinya?',
            'waktu_kirim' => now(),
            'dibaca_pada' => now(),
        ]);

        $this->actingAs($siswaUser)
            ->patch("/percakapan/{$percakapan->id_percakapan}/status-baca", ['aksi' => 'belum_dibaca'])
            ->assertRedirect('/percakapan');

        $this->assertNull($pesanLawan->fresh()->dibaca_pada);

        $this->actingAs($siswaUser)
            ->patch("/percakapan/{$percakapan->id_percakapan}/status-baca", ['aksi' => 'dibaca'])
            ->assertRedirect('/percakapan');

        $this->assertNotNull($pesanLawan->fresh()->dibaca_pada);
    }

    public function test_peserta_bisa_mengirim_balasan_quote_dan_mengunduh_transkrip_csv_terproteksi(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();
        $pengajarUser = Pengguna::findOrFail($pengajar->id_pengguna);

        $percakapan = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now(),
        ]);

        $this->actingAs($siswaUser)->post("/percakapan/{$percakapan->id_percakapan}/anak", [
            'isi' => 'Siap Pak, sudah paham.',
            'balas_ke_nama' => $pengajarUser->nama,
            'balas_ke_cuplikan' => 'Coba ulangi bagian 3NF ya.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        PesanPribadi::create([
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengguna_pengirim' => $siswaUser->id_pengguna,
            'isi' => '=SUM(1,2)',
            'waktu_kirim' => now(),
        ]);

        $this->actingAs($siswaUser)
            ->get("/percakapan/{$percakapan->id_percakapan}")
            ->assertOk()
            ->assertSee($pengajarUser->nama)
            ->assertSee('Coba ulangi bagian 3NF ya.')
            ->assertSee('Siap Pak, sudah paham.');

        $response = $this->actingAs($siswaUser)
            ->get("/percakapan/{$percakapan->id_percakapan}/ekspor-csv")
            ->assertOk();

        $csvContent = $response->streamedContent();
        $this->assertStringContainsString('Waktu Kirim', $csvContent);
        $this->assertStringContainsString("'=SUM(1,2)", $csvContent);
    }

    public function test_pencarian_dan_filter_status_pada_daftar_percakapan_bekerja(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();

        $percakapanTertutup = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'tertutup',
            'terbuka_pada' => now()->subDay(),
            'tertutup_pada' => now(),
        ]);

        PesanPribadi::create([
            'id_percakapan' => $percakapanTertutup->id_percakapan,
            'id_pengguna_pengirim' => $siswaUser->id_pengguna,
            'isi' => 'KataKunciUnikArsipPbi17',
            'waktu_kirim' => now(),
        ]);

        $this->actingAs($siswaUser)
            ->get('/percakapan?status=tertutup&q=KataKunciUnikArsipPbi17')
            ->assertOk()
            ->assertSee('KataKunciUnikArsipPbi17');
    }

    public function test_siswa_melanjutkan_ruang_percakapan_terbuka_dengan_pengajar_yang_sama(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();

        $ruangTerbuka = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now()->subHour(),
            'tertutup_pada' => null,
        ]);

        $hasil = app(\App\Services\PercakapanService::class)
            ->bukaAtauBuatPercakapan($siswaUser, $pengajar->id_pengajar, 'Pesan lanjutan pada ruang terbuka');

        $this->assertSame($ruangTerbuka->id_percakapan, $hasil->id_percakapan);
        $this->assertDatabaseHas('pesan_pribadi', [
            'id_percakapan' => $ruangTerbuka->id_percakapan,
            'isi' => 'Pesan lanjutan pada ruang terbuka',
        ]);
    }

    public function test_siswa_membuat_ruang_percakapan_baru_jika_ruang_sebelumnya_sudah_tertutup(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();

        PercakapanPribadi::where('id_siswa', $siswa->id_siswa)
            ->where('id_pengajar', $pengajar->id_pengajar)
            ->update(['status' => 'tertutup', 'tertutup_pada' => now()]);

        $ruangTertutup = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'tertutup',
            'terbuka_pada' => now()->subDay(),
            'tertutup_pada' => now()->subHour(),
        ]);

        $ruangBaru = app(\App\Services\PercakapanService::class)
            ->bukaAtauBuatPercakapan($siswaUser, $pengajar->id_pengajar, 'Pesan baru setelah ruang ditutup');

        $this->assertNotSame($ruangTertutup->id_percakapan, $ruangBaru->id_percakapan);
        $this->assertSame('terbuka', $ruangBaru->status);
        $this->assertDatabaseHas('pesan_pribadi', [
            'id_percakapan' => $ruangBaru->id_percakapan,
            'isi' => 'Pesan baru setelah ruang ditutup',
        ]);
    }
}