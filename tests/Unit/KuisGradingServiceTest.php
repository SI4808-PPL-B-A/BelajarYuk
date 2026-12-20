<?php

namespace Tests\Unit;

use App\Models\JawabanKuis;
use App\Models\JenjangPendidikan;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\KunciJawaban;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\User;
use App\Services\KuisGradingService;
use App\Support\EvaluasiHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KuisGradingServiceTest extends TestCase
{
    use RefreshDatabase;

    private KuisGradingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new KuisGradingService();
    }

    public function test_evaluasi_jawaban_otomatis_dan_manual_uraian(): void
    {
        $pg = new Soal(['tipe' => 'pilihan_ganda', 'pernyataan' => 'Ibu kota?']);
        $pg->setRelation('kunci', collect([new KunciJawaban(['jawaban_benar' => 'B'])]));

        $benar = $this->service->evaluasiJawaban($pg, 'b', 25);
        $this->assertSame(25.0, $benar['skor']);
        $this->assertSame('Benar (otomatis)', $benar['penilaian']);

        $salah = $this->service->evaluasiJawaban($pg, 'C', 25);
        $this->assertSame(0.0, $salah['skor']);
        $this->assertSame('Salah (otomatis)', $salah['penilaian']);

        $uraian = new Soal(['tipe' => 'uraian', 'pernyataan' => 'Jelaskan']);
        $uraian->setRelation('kunci', collect());
        $manual = $this->service->evaluasiJawaban($uraian, 'Penjelasan panjang', 40);
        $this->assertNull($manual['skor']);
        $this->assertSame('Menunggu penilaian pengajar', $manual['penilaian']);
    }

    public function test_ekstraksi_pilihan_ganda_dan_analitik_kelas(): void
    {
        $soal = new Soal([
            'tipe'       => 'pilihan_ganda',
            'pernyataan' => "Hasil 3 x 4?\nA. 7\nB. 12\nC. 14\nD. 16",
        ]);
        $ekstrak = EvaluasiHelper::extractPilihanGanda($soal);
        $this->assertSame('Hasil 3 x 4?', $ekstrak['teks']);
        $this->assertSame(['A' => '7', 'B' => '12', 'C' => '14', 'D' => '16'], $ekstrak['opsi']);

        $kuis = new Kuis();
        $rekap = collect([
            ['totalSkor' => 80.0, 'menunggu' => 0],
            ['totalSkor' => 100.0, 'menunggu' => 0],
            ['totalSkor' => 60.0, 'menunggu' => 1],
        ]);
        $analitik = $this->service->hitungAnalitikKelas($kuis, $rekap);

        $this->assertSame(3, $analitik['jumlah_peserta']);
        $this->assertSame(80.0, $analitik['rata_rata']);
        $this->assertSame(100.0, $analitik['tertinggi']);
        $this->assertSame(60.0, $analitik['terendah']);
        $this->assertSame(1, $analitik['menunggu_uraian']);
    }

    public function test_tentukan_predikat_untuk_seluruh_rentang_nilai(): void
    {
        $this->assertSame('Sangat Baik', $this->service->tentukanPredikat(90.0));
        $this->assertSame('Sangat Baik', $this->service->tentukanPredikat(85.0));
        $this->assertSame('Baik', $this->service->tentukanPredikat(75.0));
        $this->assertSame('Cukup', $this->service->tentukanPredikat(60.0));
        $this->assertSame('Perlu Remedial', $this->service->tentukanPredikat(59.9));
    }

    public function test_siswa_belum_mengerjakan_dan_baris_csv_predikat(): void
    {
        $pengajar = EvaluasiHelper::resolvePengajar(User::factory()->create(['role' => 'pengajar']));
        $siswaSudah = EvaluasiHelper::resolveSiswa(User::factory()->create(['role' => 'siswa', 'name' => 'Siswa Sudah']));
        $siswaBelum = EvaluasiHelper::resolveSiswa(User::factory()->create(['role' => 'siswa', 'name' => 'Siswa Belum']));

        $jenjang = JenjangPendidikan::create(['nama' => 'SMP', 'urutan' => 1]);
        $mapel = MataPelajaran::create(['kode' => 'MTK-U', 'nama' => 'Matematika Uji', 'id_jenjang' => $jenjang->id_jenjang]);
        $kelas = Kelas::create([
            'nama'         => 'Kelas 8U',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => $pengajar->id_pengajar,
            'tahun_ajaran' => '2026/2027',
            'kuota'        => 30,
            'status_aktif' => true,
        ]);

        DB::table('anggota_kelas')->insert([
            ['id_kelas' => $kelas->id_kelas, 'id_siswa' => $siswaSudah->id_siswa, 'bergabung_pada' => now()],
            ['id_kelas' => $kelas->id_kelas, 'id_siswa' => $siswaBelum->id_siswa, 'bergabung_pada' => now()],
        ]);

        $kuis = Kuis::create([
            'id_kelas'    => $kelas->id_kelas,
            'id_pengajar' => $pengajar->id_pengajar,
            'judul'       => 'Kuis Uji Predikat',
            'status'      => 'aktif',
        ]);
        $soal = Soal::create([
            'id_mapel'   => $mapel->id_mapel,
            'tipe'       => 'isian',
            'pernyataan' => '1 + 1?',
            'versi'      => 1,
            'status'     => 'aktif',
        ]);
        $kuis->soal()->attach($soal->id_soal, ['bobot' => 100, 'urutan' => 1]);

        JawabanKuis::create([
            'id_kuis'          => $kuis->id_kuis,
            'id_siswa'         => $siswaSudah->id_siswa,
            'id_soal'          => $soal->id_soal,
            'pilihan_terpilih' => '2',
            'skor'             => 90,
            'penilaian'        => 'Benar (otomatis)',
        ]);

        $belum = $this->service->siswaBelumMengerjakan($kuis);
        $this->assertCount(1, $belum);
        $this->assertSame($siswaBelum->id_siswa, $belum->first()->id_siswa);

        $baris = $this->service->barisCsvHasil($kuis);
        $this->assertCount(1, $baris);
        $this->assertSame('Sangat Baik', $baris[0][6]);
    }
}
