<?php

namespace Tests\Feature;

use App\Models\JenjangPendidikan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkademikDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_akademik_dapat_diakses(): void
    {
        JenjangPendidikan::create([
            'nama'      => 'SD',
            'deskripsi' => 'Kelas 1 sampai 6',
            'urutan'    => 1,
        ]);

        $response = $this->get('/akademik');

        $response->assertOk()
            ->assertSee('BelajarYuk')
            ->assertSee('PBI-04 Jenjang Pendidikan')
            ->assertSee('+ Tambah Jenjang')
            ->assertSee('SD')
            ->assertSee('Kelas 1 sampai 6');
    }
}

