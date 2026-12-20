<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi14AttendanceBulkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_pengajar_dapat_menyimpan_dan_memperbarui_satu_lembar_presensi(): void
    {
        $pengajar = Pengguna::where('peran', 'pengajar')->firstOrFail();
        $kelas = Kelas::where('id_pengajar', $pengajar->pengajar->id_pengajar)
            ->with('siswa')
            ->firstOrFail();
        $tanggal = '2040-04-20';
        $absensi = $kelas->siswa->values()->map(fn ($siswa, $indeks) => [
            'id_siswa' => $siswa->id_siswa,
            'status' => $indeks % 2 === 0 ? 'hadir' : 'izin',
            'keterangan' => "Catatan {$indeks}",
        ])->all();

        $this->actingAs($pengajar)->get(route('absensi.bulk.index', [
            'id_kelas' => $kelas->id_kelas,
            'tanggal_pertemuan' => $tanggal,
        ]))
            ->assertOk()
            ->assertViewHas('daftarSiswa', fn ($daftar) => $daftar->count() === $kelas->siswa->count());

        $url = route('absensi.bulk.store');
        $this->actingAs($pengajar)->post($url, [
            'id_kelas' => $kelas->id_kelas,
            'tanggal_pertemuan' => $tanggal,
            'attendances' => $absensi,
        ])->assertRedirect(route('absensi.index', [
            'id_kelas' => $kelas->id_kelas,
            'tanggal_dari' => $tanggal,
            'tanggal_sampai' => $tanggal,
        ]));

        $this->assertSame($kelas->siswa->count(), Absensi::where('id_kelas', $kelas->id_kelas)
            ->where('tanggal_pertemuan', $tanggal)
            ->count());

        $absensi[0]['status'] = 'sakit';
        $absensi[0]['keterangan'] = 'Diperbarui melalui lembar presensi.';
        $this->actingAs($pengajar)->post($url, [
            'id_kelas' => $kelas->id_kelas,
            'tanggal_pertemuan' => $tanggal,
            'attendances' => $absensi,
        ])->assertRedirect();

        $this->assertSame($kelas->siswa->count(), Absensi::where('id_kelas', $kelas->id_kelas)
            ->where('tanggal_pertemuan', $tanggal)
            ->count());
        $this->assertDatabaseHas('absensi', [
            'id_kelas' => $kelas->id_kelas,
            'id_siswa' => $absensi[0]['id_siswa'],
            'tanggal_pertemuan' => $tanggal,
            'status' => 'sakit',
            'keterangan' => 'Diperbarui melalui lembar presensi.',
        ]);
    }

    public function test_pengajar_tidak_dapat_memuat_atau_mengirim_lembar_kelas_lain(): void
    {
        $pengajar = Pengguna::where('peran', 'pengajar')->firstOrFail();
        $kelasLain = Kelas::where('id_pengajar', '<>', $pengajar->pengajar->id_pengajar)->firstOrFail();

        $this->actingAs($pengajar)->get(route('absensi.bulk.index', [
            'id_kelas' => $kelasLain->id_kelas,
            'tanggal_pertemuan' => '2040-04-21',
        ]))->assertNotFound();

        $this->actingAs($pengajar)->post(route('absensi.bulk.store'), [
            'id_kelas' => $kelasLain->id_kelas,
            'tanggal_pertemuan' => '2040-04-21',
            'attendances' => [],
        ])->assertNotFound();
    }
}
