<?php

namespace Tests\Unit;

use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Services\PengumpulanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengumpulanServiceTest extends TestCase
{
    use RefreshDatabase;

    private PengumpulanService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PengumpulanService();
    }

    public function test_tentukan_status_ketepatan_sesuai_batas_waktu(): void
    {
        $batas = now()->addHour()->startOfSecond();
        $tugas = new Tugas(['batas_waktu' => $batas]);

        $this->assertSame('tepat_waktu', $this->service->tentukanStatusKetepatan($tugas, $batas->copy()->subMinutes(10)));
        $this->assertSame('tepat_waktu', $this->service->tentukanStatusKetepatan($tugas, $batas->copy()));
        $this->assertSame('terlambat', $this->service->tentukanStatusKetepatan($tugas, $batas->copy()->addMinute()));

        $tanpaTenggat = new Tugas(['batas_waktu' => null]);
        $this->assertSame('tepat_waktu', $this->service->tentukanStatusKetepatan($tanpaTenggat));
    }

    public function test_hitung_statistik_pengumpulan_akurat(): void
    {
        $koleksi = collect([
            new PengumpulanTugas(['status' => 'tepat_waktu', 'nilai' => 90]),
            new PengumpulanTugas(['status' => 'tepat_waktu', 'nilai' => null]),
            new PengumpulanTugas(['status' => 'terlambat', 'nilai' => 75]),
            new PengumpulanTugas(['status' => 'draf', 'nilai' => null]),
        ]);

        $stat = $this->service->hitungStatistik($koleksi);

        $this->assertSame(4, $stat['total']);
        $this->assertSame(2, $stat['tepat_waktu']);
        $this->assertSame(1, $stat['terlambat']);
        $this->assertSame(1, $stat['draf']);
        $this->assertSame(2, $stat['dinilai']);
    }
}
