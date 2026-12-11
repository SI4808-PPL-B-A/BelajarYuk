<?php

namespace Tests\Unit;

use App\Models\Kuis;
use App\Models\KunciJawaban;
use App\Models\Soal;
use App\Services\KuisGradingService;
use App\Support\EvaluasiHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
