<?php

namespace Tests\Unit;

use App\Models\ProgramPendidikan;
use App\Services\BeasiswaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class BeasiswaServiceTest extends TestCase
{
    use RefreshDatabase;

    private BeasiswaService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new BeasiswaService();
    }

    public function test_label_dan_sisa_hari_tenggat_program_pendidikan(): void
    {
        $tanpaTenggat = new ProgramPendidikan(['tenggat' => null]);
        $hariIni = new ProgramPendidikan(['tenggat' => now()->toDateString()]);
        $limaHariLagi = new ProgramPendidikan(['tenggat' => now()->addDays(5)->toDateString()]);
        $sudahLewat = new ProgramPendidikan(['tenggat' => now()->subDays(2)->toDateString()]);

        $this->assertNull($tanpaTenggat->sisaHariTenggat());
        $this->assertSame('Tanpa batas waktu', $tanpaTenggat->labelTenggat());

        $this->assertSame(0, $hariIni->sisaHariTenggat());
        $this->assertSame('Berakhir hari ini', $hariIni->labelTenggat());
        $this->assertFalse($hariIni->isLewatTenggat());

        $this->assertSame(5, $limaHariLagi->sisaHariTenggat());
        $this->assertSame('Sisa 5 hari', $limaHariLagi->labelTenggat());

        $this->assertTrue($sudahLewat->isLewatTenggat());
        $this->assertSame('Tenggat terlewati', $sudahLewat->labelTenggat());
    }

    public function test_statistik_admin_dan_filter_tenggat_aktif_berjalan_akurat(): void
    {
        $this->service->simpan([
            'nama_program' => 'Beasiswa Aktif 100%',
            'tenggat'      => now()->addDays(10)->toDateString(),
            'status'       => 'dibuka',
        ]);
        $this->service->simpan([
            'nama_program' => 'Beasiswa Tenggat Lewat',
            'tenggat'      => now()->subDays(3)->toDateString(),
            'status'       => 'dibuka',
        ]);
        $this->service->simpan([
            'nama_program' => 'Beasiswa Ditutup',
            'tenggat'      => now()->addDays(5)->toDateString(),
            'status'       => 'ditutup',
        ]);
        $this->service->simpan([
            'nama_program' => 'Beasiswa Arsip',
            'tenggat'      => null,
            'status'       => 'arsip',
        ]);

        $stat = $this->service->statistikAdmin();
        $this->assertSame(4, $stat['total']);
        $this->assertSame(2, $stat['dibuka']);
        $this->assertSame(1, $stat['ditutup']);
        $this->assertSame(1, $stat['arsip']);

        $portalAktif = $this->service->daftarPortal(Request::create('/siswa/beasiswa', 'GET', ['hanya_aktif' => '1']));
        $this->assertSame(1, $portalAktif->total());
        $this->assertSame('Beasiswa Aktif 100%', $portalAktif->items()[0]->nama_program);

        $cariWildcard = $this->service->daftarPortal(Request::create('/siswa/beasiswa', 'GET', ['q' => '100%']));
        $this->assertSame(1, $cariWildcard->total());
    }
}
