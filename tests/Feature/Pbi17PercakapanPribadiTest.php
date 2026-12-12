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
}
