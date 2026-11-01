<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\SlotBimbingan;
use App\Models\Tugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Mengunci perbaikan yang diminta pengguna: data hanya terlihat pada kelas yang
 * benar, dropdown memakai nama, jam gaya Indonesia 24 jam, cara pengumpulan
 * ditentukan pengajar, dan percakapan ditampilkan sebagai ruang obrolan.
 */
class PerbaikanTampilanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function akun(string $email): Pengguna
    {
        return Pengguna::where('email', $email)->firstOrFail();
    }

    public function test_siswa_hanya_melihat_materi_kelasnya_sendiri(): void
    {
        $nadia = $this->akun('nadia@belajaryuk.test');
        $kelasNadia = DB::table('anggota_kelas')->where('id_siswa', $nadia->siswa->id_siswa)->pluck('id_kelas')->all();
        $mapelNadia = DB::table('kelas')->whereIn('id_kelas', $kelasNadia)->pluck('id_mapel')->all();

        $milikNadia = DB::table('materi')
            ->join('topik', 'topik.id_topik', '=', 'materi.id_topik')
            ->join('bab', 'bab.id_bab', '=', 'topik.id_bab')
            ->whereIn('bab.id_mapel', $mapelNadia)->pluck('materi.id_materi')->all();
        $diLuarNadia = DB::table('materi')
            ->join('topik', 'topik.id_topik', '=', 'materi.id_topik')
            ->join('bab', 'bab.id_bab', '=', 'topik.id_bab')
            ->whereNotIn('bab.id_mapel', $mapelNadia)->pluck('materi.id_materi')->all();

        $response = $this->actingAs($nadia)->get('/materi');
        $response->assertOk();

        foreach ($milikNadia as $id) {
            $response->assertSee('/materi/'.$id, false);
        }

        $this->assertNotEmpty($diLuarNadia, 'Seeder harus menyisakan materi dari jenjang lain.');
        foreach ($diLuarNadia as $id) {
            $response->assertDontSee('/materi/'.$id, false);
        }
    }

    public function test_pilihan_dropdown_memakai_nama_bukan_nis(): void
    {
        $pengajar = $this->akun('sari@belajaryuk.test');
        $nadia = $this->akun('nadia@belajaryuk.test');

        $form = $this->actingAs($pengajar)->get('/perkembangan/baru');
        $form->assertOk()->assertSee($nadia->nama);

        // NIS tetap kolom data, tetapi tidak dipakai sebagai teks pilihan dropdown.
        $opsi = collect(explode("\n", $form->content()))
            ->filter(fn ($l) => str_contains($l, '<option value='))->implode("\n");
        $this->assertStringNotContainsString($nadia->siswa->nis, $opsi);

        $idKelas = DB::table('kelas')->where('id_pengajar', $pengajar->pengajar->id_pengajar)->value('id_kelas');
        $this->actingAs($pengajar)->get('/kelas/'.$idKelas)
            ->assertOk()->assertSee('Nadia Rahmawati');
    }

    public function test_waktu_ditampilkan_gaya_indonesia_dua_puluh_empat_jam(): void
    {
        $html = $this->actingAs($this->akun('admin@belajaryuk.test'))->get('/materi')->content();

        $this->assertMatchesRegularExpression(
            '/\d{1,2} (Jan|Feb|Mar|Apr|Mei|Jun|Jul|Agu|Sep|Okt|Nov|Des) \d{4} \d{2}\.\d{2}/', $html);
        $this->assertStringNotContainsString('AM', $html);
        $this->assertStringNotContainsString('PM', $html);
    }

    public function test_menu_samping_tidak_menampilkan_kode_pbi(): void
    {
        $html = $this->actingAs($this->akun('admin@belajaryuk.test'))->get('/beranda')->content();

        $this->assertStringNotContainsString('class="pbi"', $html);
        $this->assertDoesNotMatchRegularExpression('/PBI-\d+|INF-\d+/', $html);
    }

    public function test_cara_pengumpulan_dari_pengajar_dipaksakan_pada_siswa(): void
    {
        $tugas = Tugas::firstOrFail();
        DB::table('tugas')->where('id_tugas', $tugas->id_tugas)->update(['metode_pengumpulan' => 'ketikan']);
        $siswa = $this->akun('tiara@belajaryuk.test');

        $this->actingAs($siswa)->post('/pengumpulan', [
            'id_tugas' => $tugas->id_tugas,
            'status' => 'terkirim',
            'tautan' => 'https://youtu.be/contoh',
        ])->assertSessionHasErrors('isi_teks');

        $this->assertFalse(DB::table('pengumpulan_tugas')->where('id_tugas', $tugas->id_tugas)
            ->where('id_siswa', $siswa->siswa->id_siswa)->exists());
    }

    public function test_siswa_dapat_mengunggah_berkas_dan_versi_naik_otomatis(): void
    {
        $tugas = Tugas::firstOrFail();
        DB::table('tugas')->where('id_tugas', $tugas->id_tugas)->update(['metode_pengumpulan' => 'berkas']);
        $siswa = $this->akun('tiara@belajaryuk.test');

        $this->actingAs($siswa)->post('/pengumpulan', [
            'id_tugas' => $tugas->id_tugas,
            'status' => 'terkirim',
            'path_berkas' => UploadedFile::fake()->create('jawaban.pdf', 30, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $baru = DB::table('pengumpulan_tugas')
            ->where('id_siswa', $siswa->siswa->id_siswa)->orderByDesc('id_pengumpulan')->first();

        $this->assertNotNull($baru);
        $this->assertStringStartsWith('uploads/pengumpulan/', $baru->path_berkas);
        $this->assertSame(1, (int) $baru->versi);

        $this->actingAs($siswa)->put('/pengumpulan/'.$baru->id_pengumpulan, [
            'id_tugas' => $tugas->id_tugas,
            'status' => 'terkirim',
        ])->assertSessionHasNoErrors();

        $ini = DB::table('pengumpulan_tugas')->where('id_pengumpulan', $baru->id_pengumpulan)->first();
        $this->assertSame(2, (int) $ini->versi, 'Versi naik otomatis saat jawaban diperbarui.');
    }

    public function test_percakapan_ditampilkan_sebagai_ruang_obrolan(): void
    {
        $nadia = $this->akun('nadia@belajaryuk.test');
        $id = DB::table('percakapan_pribadi')->where('id_siswa', $nadia->siswa->id_siswa)->value('id_percakapan');

        $halaman = $this->actingAs($nadia)->get('/percakapan/'.$id);
        $halaman->assertOk()
            ->assertSee('gelembung-saya', false)
            ->assertSee('gelembung-lawan', false)
            ->assertSee('Percakapan dengan Sari Wulandari');

        $dibaca = DB::table('pesan_pribadi')->where('id_percakapan', $id)
            ->where('id_pengguna_pengirim', $this->akun('sari@belajaryuk.test')->id_pengguna)
            ->whereNotNull('dibaca_pada')->count();
        $this->assertGreaterThan(0, $dibaca, 'Pesan masuk ditandai dibaca saat percakapan dibuka.');
    }

    public function test_siswa_memesan_slot_dan_pengajar_yang_menentukan_status(): void
    {
        $slot = SlotBimbingan::where('status', 'terbuka')->firstOrFail();
        $siswa = $this->akun('rizky@belajaryuk.test');

        $this->actingAs($siswa)->get('/bimbingan/baru')->assertOk()->assertDontSee('name="status"', false);

        $this->actingAs($siswa)->post('/bimbingan', [
            'id_slot' => $slot->id_slot,
            'catatan_siswa' => 'Saya ingin membahas tugas terakhir.',
        ])->assertSessionHasNoErrors();

        $pesan = DB::table('permintaan_bimbingan')->where('id_siswa', $siswa->siswa->id_siswa)
            ->orderByDesc('id_bimbingan')->firstOrFail();
        $this->assertSame((int) $slot->id_slot, (int) $pesan->id_slot);
        $this->assertSame((int) $slot->id_pengajar, (int) $pesan->id_pengajar,
            'Pengajar ikut dari slot, bukan dipilih siswa.');
        $this->assertSame('menunggu', $pesan->status);

        $this->actingAs($this->akun('sari@belajaryuk.test'))
            ->patch('/bimbingan/'.$pesan->id_bimbingan, ['status' => 'disetujui']);

        $this->assertSame('disetujui', DB::table('permintaan_bimbingan')
            ->where('id_bimbingan', $pesan->id_bimbingan)->value('status'));
    }
}
