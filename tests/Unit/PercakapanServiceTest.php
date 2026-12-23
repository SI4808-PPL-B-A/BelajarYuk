<?php

namespace Tests\Unit;

use App\Models\Pengajar;
use App\Models\Pengguna;
use App\Models\PercakapanPribadi;
use App\Models\PesanPribadi;
use App\Models\Siswa;
use App\Services\PercakapanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PercakapanServiceTest extends TestCase
{
    use RefreshDatabase;

    private PercakapanService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->service = app(PercakapanService::class);
    }

    public function test_sanitasi_nilai_csv_menetralkan_karakter_formula_berbahaya(): void
    {
        $this->assertSame("'=SUM(A1:A2)", $this->service->sanitasiNilaiCsv('=SUM(A1:A2)'));
        $this->assertSame("'+1+2", $this->service->sanitasiNilaiCsv('+1+2'));
        $this->assertSame("'-100", $this->service->sanitasiNilaiCsv('-100'));
        $this->assertSame("'@cmd", $this->service->sanitasiNilaiCsv('@cmd'));
        $this->assertSame("'\tmalicious", $this->service->sanitasiNilaiCsv("\tmalicious"));
        $this->assertSame("'\rmalicious", $this->service->sanitasiNilaiCsv("\rmalicious"));

        $this->assertSame('Halo Pak, terima kasih.', $this->service->sanitasiNilaiCsv('Halo Pak, terima kasih.'));
        $this->assertSame('', $this->service->sanitasiNilaiCsv(null));
    }

    public function test_apakah_peserta_mengizinkan_peserta_dan_menolak_admin_serta_profil_kosong(): void
    {
        $siswaUser = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswa = Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = Pengajar::firstOrFail();
        $pengajarUser = Pengguna::findOrFail($pengajar->id_pengguna);
        $adminUser = Pengguna::where('peran', 'admin')->firstOrFail();

        $percakapan = PercakapanPribadi::create([
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'status' => 'terbuka',
            'terbuka_pada' => now(),
        ]);

        $this->assertTrue($this->service->apakahPeserta($siswaUser, $percakapan));
        $this->assertTrue($this->service->apakahPeserta($pengajarUser, $percakapan));
        $this->assertFalse($this->service->apakahPeserta($adminUser, $percakapan));

        // Fail-closed: akun siswa tanpa baris profil di tabel siswa
        $siswaTanpaProfil = Pengguna::create([
            'nama' => 'Siswa Tanpa Profil',
            'email' => 'tanpa-profil-unit@belajaryuk.test',
            'kata_sandi' => bcrypt('password'),
            'peran' => 'siswa',
        ]);
        $this->assertFalse($this->service->apakahPeserta($siswaTanpaProfil, $percakapan));
    }

    public function test_pastikan_pesan_milik_percakapan_menolak_idor_dengan_404(): void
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
            'isi' => 'Pesan milik percakapan B',
            'waktu_kirim' => now(),
        ]);

        try {
            $this->service->pastikanPesanMilikPercakapan($percakapanA, $pesanDiB);
            $this->fail('Seharusnya melempar HttpException 404 untuk pesan lintas percakapan.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
    }

    public function test_toggle_tandai_dibaca_dan_belum_dibaca_serta_hitung_belum_dibaca(): void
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

        // Belum ada pesan dari lawan -> tandai belum dibaca mengembalikan false
        $this->assertFalse($this->service->tandaiBelumDibacaUntukPenerima($percakapan, $siswaUser));

        $pesanPengajar = PesanPribadi::create([
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengguna_pengirim' => $pengajarUser->id_pengguna,
            'isi' => 'Silakan cek materi bab 3 ya.',
            'waktu_kirim' => now(),
            'dibaca_pada' => null,
        ]);

        $percakapan->load('pesan');
        $this->assertSame(1, $this->service->hitungBelumDibaca($percakapan, $siswaUser));
        $this->assertSame(0, $this->service->hitungBelumDibaca($percakapan, $pengajarUser));

        $jumlahTerubah = $this->service->tandaiDibacaUntukPenerima($percakapan, $siswaUser);
        $this->assertSame(1, $jumlahTerubah);
        $this->assertNotNull($pesanPengajar->fresh()->dibaca_pada);

        $this->assertTrue($this->service->tandaiBelumDibacaUntukPenerima($percakapan, $siswaUser));
        $this->assertNull($pesanPengajar->fresh()->dibaca_pada);
    }

    public function test_bangun_baris_csv_memformat_header_dan_sanitasi_isi(): void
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
            'isi' => '=HYPERLINK("http://contoh.test")',
            'waktu_kirim' => now(),
            'dibaca_pada' => null,
        ]);

        $baris = $this->service->bangunBarisCsv($percakapan);

        $this->assertCount(2, $baris);
        $this->assertSame(['No', 'Waktu Kirim', 'Pengirim', 'Peran', 'Isi Pesan', 'Status Dibaca', 'Waktu Dibaca'], $baris[0]);
        $this->assertSame("'=HYPERLINK(\"http://contoh.test\")", $baris[1][4]);
        $this->assertSame('Terkirim', $baris[1][5]);
    }
}