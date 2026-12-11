<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lencana lonceng hanya menghitung pesan yang belum dibuka. Membuka daftar
 * maupun satu pesan menandai dibaca, sehingga angkanya hilang sendiri.
 */
class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $pengajar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->pengajar = Pengguna::where('email', 'sari@belajaryuk.test')->firstOrFail();
    }

    private function belumDibaca(): int
    {
        return Notifikasi::where('id_penerima', $this->pengajar->id_pengguna)
            ->whereNull('dibaca_pada')->count();
    }

    public function test_daftar_notifikasi_menghapus_lencana_setelah_dibuka(): void
    {
        $this->assertGreaterThan(0, $this->belumDibaca());
        $this->actingAs($this->pengajar)->get('/beranda')->assertSee('badge-n', false);

        $this->actingAs($this->pengajar)->get('/notifikasi')
            ->assertOk()
            ->assertDontSee('badge-n', false);

        $this->assertSame(0, $this->belumDibaca());
    }

    public function test_membuka_satu_pesan_hanya_menandai_pesan_itu(): void
    {
        $awal = $this->belumDibaca();
        $kedua = Notifikasi::create([
            'id_penerima' => $this->pengajar->id_pengguna, 'tipe' => 'pengumuman',
            'isi' => 'Pengumuman baru: Ujian akhir semester.', 'dikirim_pada' => now(),
        ]);
        $pertama = Notifikasi::where('id_penerima', $this->pengajar->id_pengguna)
            ->whereKeyNot($kedua->id_notifikasi)->firstOrFail();

        $this->actingAs($this->pengajar)->get("/notifikasi/{$pertama->id_notifikasi}")->assertOk();

        $this->assertNotNull($pertama->refresh()->dibaca_pada);
        $this->assertNull($kedua->refresh()->dibaca_pada);
        $this->assertSame($awal, $this->belumDibaca());
    }
}
