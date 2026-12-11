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
}
