<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Profil pengguna: data diri, foto, dan kata sandi untuk setiap peran.
 */
class ProfilTest extends TestCase
{
    use RefreshDatabase;

    private string $direktori;

    private array $berkasSemula = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->direktori = public_path('uploads/profil');
        File::ensureDirectoryExists($this->direktori);
        $this->berkasSemula = array_map(fn ($f) => $f->getFilename(), File::files($this->direktori));
    }

    protected function tearDown(): void
    {
        foreach (File::files($this->direktori) as $berkas) {
            if (! in_array($berkas->getFilename(), $this->berkasSemula, true)) {
                File::delete($berkas->getPathname());
            }
        }

        parent::tearDown();
    }

    private function akun(string $surel): Pengguna
    {
        return Pengguna::where('email', $surel)->firstOrFail();
    }

    private function fakePng(string $nama): UploadedFile
    {
        $png1x1 = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($nama, $png1x1);
    }

    public function test_siswa_mengubah_data_diri_dan_unggah_foto(): void
    {
        $siswa = $this->akun('nadia@belajaryuk.test');

        $this->actingAs($siswa)->get('/profil')->assertOk()->assertSee('Data diri');

        $this->actingAs($siswa)->put('/profil', [
            'nama' => 'Nadia Permana',
            'email' => 'nadia@belajaryuk.test',
            'tanggal_lahir' => '2007-05-16',
            'alamat' => 'Jalan Cikutra 12',
            'foto' => $this->fakePng('nadia.png'),
        ])->assertRedirect('/profil')->assertSessionHas('sukses');

        $siswa->refresh();
        $this->assertSame('Nadia Permana', $siswa->nama);
        $this->assertNotNull($siswa->foto_profil);
        $this->assertFileExists($this->direktori . '/' . $siswa->foto_profil);
        $this->assertSame('2007-05-16', (string) $siswa->siswa->tanggal_lahir);
        $this->assertSame('Jalan Cikutra 12', $siswa->siswa->alamat);

        $this->actingAs($siswa)->get('/profil')
            ->assertOk()
            ->assertSee('uploads/profil/' . $siswa->foto_profil, false);
    }

    public function test_pengajar_mengubah_biografi_dan_menghapus_foto(): void
    {
        $pengajar = $this->akun('sari@belajaryuk.test');

        $this->actingAs($pengajar)->put('/profil', [
            'nama' => $pengajar->nama,
            'email' => $pengajar->email,
            'biografi' => 'Mengajar jaringan dan basis data.',
            'pendidikan_terakhir' => 'S-2 Ilmu Komputer',
            'foto' => $this->fakePng('sari.png'),
        ])->assertRedirect('/profil');

        $pengajar->refresh();
        $this->assertNotNull($pengajar->foto_profil);
        $berkas = $this->direktori . '/' . $pengajar->foto_profil;

        $this->actingAs($pengajar)->delete('/profil/foto')->assertRedirect('/profil');

        $pengajar->refresh();
        $this->assertNull($pengajar->foto_profil);
        $this->assertFileDoesNotExist($berkas);
        $this->assertSame('S-2 Ilmu Komputer', $pengajar->pengajar->pendidikan_terakhir);
    }

    public function test_penggantian_kata_sandi_memeriksa_sandi_lama(): void
    {
        $admin = $this->akun('admin@belajaryuk.test');

        $this->actingAs($admin)->put('/profil/sandi', [
            'sandi_lama' => 'tidakcocok',
            'sandi_baru' => 'sandibaru123',
            'sandi_baru_confirmation' => 'sandibaru123',
        ])->assertRedirect('/profil')->assertSessionHas('gagal');

        $this->actingAs($admin)->put('/profil/sandi', [
            'sandi_lama' => 'password',
            'sandi_baru' => 'sandibaru123',
            'sandi_baru_confirmation' => 'sandibaru123',
        ])->assertRedirect('/profil')->assertSessionHas('sukses');

        $penyimpan = $this->akun('admin@belajaryuk.test');
        $this->assertTrue(password_verify('sandibaru123', $penyimpan->getAuthPassword()));
    }

    public function test_surel_duplikat_ditolak(): void
    {
        $this->actingAs($this->akun('nadia@belajaryuk.test'))->put('/profil', [
            'nama' => 'Nadia',
            'email' => 'rizky@belajaryuk.test',
        ])->assertSessionHasErrors('email');
    }
}
