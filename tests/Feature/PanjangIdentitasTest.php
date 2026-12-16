<?php

namespace Tests\Feature;

use App\Models\Pengajar;
use App\Models\Pengguna;
use App\Models\Siswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Batas panjang kolom identitas: NIS 10 digit, NIDN 12 digit, kode 3-20 karakter.
 * Peringatan tampil dua lapis, di penghitung pada formulir dan lewat validasi server.
 */
class PanjangIdentitasTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = Pengguna::where('peran', 'admin')->firstOrFail();
    }

    public function test_formulir_membawa_batas_panjang_dan_penghitung(): void
    {
        $pengajar = Pengajar::firstOrFail();

        $this->actingAs($this->admin)
            ->get("/pengajar/{$pengajar->id_pengajar}/ubah")
            ->assertOk()
            ->assertSee('data-maks="12"', false)
            ->assertSee('maxlength="12"', false)
            ->assertSee('12 digit angka');

        $siswa = Siswa::firstOrFail();

        $this->actingAs($this->admin)
            ->get("/siswa/{$siswa->id_siswa}/ubah")
            ->assertOk()
            ->assertSee('data-maks="10"', false)
            ->assertSee('10 digit angka');
    }

    public function test_nidn_kurang_digit_ditolak_dengan_pesan_indonesia(): void
    {
        $pengajar = Pengajar::firstOrFail();

        $this->actingAs($this->admin)
            ->put("/pengajar/{$pengajar->id_pengajar}", [
                'nama' => $pengajar->pengguna->nama,
                'email' => $pengajar->pengguna->email,
                'nidn' => '1988031200',
                'biografi' => $pengajar->biografi,
                'pendidikan_terakhir' => $pengajar->pendidikan_terakhir,
            ])->assertSessionHasErrors('nidn');

        $this->assertStringContainsString(
            'tepat 12 digit',
            session('errors')->first('nidn')
        );
    }

    public function test_nis_dan_nidn_panjang_sah_diterima(): void
    {
        $pengajar = Pengajar::firstOrFail();

        $this->actingAs($this->admin)
            ->put("/pengajar/{$pengajar->id_pengajar}", [
                'nama' => $pengajar->pengguna->nama,
                'email' => $pengajar->pengguna->email,
                'nidn' => '198803120007',
                'biografi' => $pengajar->biografi,
                'pendidikan_terakhir' => $pengajar->pendidikan_terakhir,
            ])->assertSessionMissing('errors');

        $this->assertSame(
            '198803120007',
            $pengajar->refresh()->nidn
        );

        $siswa = Siswa::firstOrFail();

        $this->actingAs($this->admin)
            ->put("/siswa/{$siswa->id_siswa}", [
                'id_pengguna' => $siswa->id_pengguna,
                'nis' => '2026900042',
                'id_jenjang' => $siswa->id_jenjang,
            ])->assertSessionMissing('errors');

        $this->assertSame(
            '2026900042',
            $siswa->refresh()->nis
        );
    }

    public function test_penghitung_isian_menampilkan_label_asli(): void
    {
        $pengajar = Pengajar::firstOrFail();

        $this->actingAs($this->admin)
            ->get("/pengajar/{$pengajar->id_pengajar}/ubah")
            ->assertOk()
            ->assertSee('data-label="NIDN"', false)
            ->assertSee('data-hitung="nidn"', false);
    }

    public function test_nidn_hanya_tampil_untuk_admin_dan_pengajar(): void
    {
        $pengajar = Pengajar::firstOrFail();
        $nama = $pengajar->pengguna->nama;

        foreach ([
            $this->admin,
            Pengguna::where('peran', 'pengajar')->firstOrFail()
        ] as $pengguna) {
            $this->actingAs($pengguna)
                ->get('/pengajar')
                ->assertSee($pengajar->nidn, false);

            $this->actingAs($pengguna)
                ->get("/pengajar/{$pengajar->id_pengajar}")
                ->assertSee($pengajar->nidn, false);
        }

        $siswa = Pengguna::where('peran', 'siswa')->firstOrFail();

        $this->actingAs($siswa)
            ->get('/pengajar')
            ->assertOk()
            ->assertSee($nama)
            ->assertDontSee($pengajar->nidn, false);

        $this->actingAs($siswa)
            ->get("/pengajar/{$pengajar->id_pengajar}")
            ->assertOk()
            ->assertSee($nama)
            ->assertDontSee($pengajar->nidn, false);

        // Pencarian siswa tidak boleh memakai NIDN sebagai kolom yang dicocokkan.
        $this->actingAs($siswa)
            ->get('/pengajar?q='.$pengajar->nidn)
            ->assertOk()
            ->assertDontSee($nama);
    }
}
