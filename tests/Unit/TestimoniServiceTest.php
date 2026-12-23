<?php

namespace Tests\Unit;

use App\Models\Testimoni;
use App\Models\User;
use App\Services\TestimoniService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class TestimoniServiceTest extends TestCase
{
    use RefreshDatabase;

    private TestimoniService $service;
    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new TestimoniService();
        $this->siswa = User::factory()->create([
            'name'  => 'Siswa Unit Testimoni',
            'email' => 'siswa.unit.testimoni@belajaryuk.com',
            'role'  => 'siswa',
        ]);
    }

    public function test_distribusi_dan_rata_rating_hanya_menghitung_testimoni_disetujui(): void
    {
        $t1 = $this->service->simpanUlasan($this->siswa, ['ulasan' => 'Sangat membantu belajar matematika harian.', 'rating' => 5]);
        $t2 = $this->service->simpanUlasan($this->siswa, ['ulasan' => 'Materi bagus dan terstruktur rapi.', 'rating' => 4]);
        $this->service->simpanUlasan($this->siswa, ['ulasan' => 'Masih menunggu moderasi tidak dihitung.', 'rating' => 1]);

        $this->service->moderasi($t1, 'disetujui');
        $this->service->moderasi($t2, 'disetujui');

        $distribusi = Testimoni::distribusiRatingDisetujui();
        $stat = Testimoni::statistikAdmin();

        $this->assertSame(4.5, Testimoni::rataRatingDisetujui());
        $this->assertSame(1, $distribusi[5]['jumlah']);
        $this->assertSame(50, $distribusi[5]['persen']);
        $this->assertSame(1, $distribusi[4]['jumlah']);
        $this->assertSame(50, $distribusi[4]['persen']);
        $this->assertSame(0, $distribusi[1]['jumlah']);

        $this->assertSame(3, $stat['total']);
        $this->assertSame(2, $stat['disetujui']);
        $this->assertSame(1, $stat['menunggu']);
    }

    public function test_pencarian_galeri_dan_admin_mensanitasi_wildcard_persen(): void
    {
        $t1 = $this->service->simpanUlasan($this->siswa, ['ulasan' => 'Nilai meningkat 100% setelah belajar rutin.', 'rating' => 5]);
        $t2 = $this->service->simpanUlasan($this->siswa, ['ulasan' => 'Tutor sabar menjelaskan konsep dasar.', 'rating' => 5]);

        $this->service->moderasi($t1, 'disetujui');
        $this->service->moderasi($t2, 'disetujui');

        $galeri = $this->service->daftarGaleri(Request::create('/siswa/testimoni', 'GET', ['q' => '100%']));
        $this->assertSame(1, $galeri->total());
        $this->assertStringContainsString('100%', $galeri->items()[0]->ulasan);
    }
}
