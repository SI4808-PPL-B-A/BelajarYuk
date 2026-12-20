<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\SesiAbsensi;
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
        $this->actingAs($pengajar)->post(route('absensi.sessions.store'), [
            'id_kelas' => $kelas->id_kelas,
            'tanggal_pertemuan' => $tanggal,
            'nama' => 'Aljabar Dasar',
            'jam_mulai' => '08:00',
            'jam_selesai' => '08:45',
        ])->assertRedirect();
        $session = SesiAbsensi::where('id_kelas', $kelas->id_kelas)
            ->whereDate('tanggal_pertemuan', $tanggal)
            ->firstOrFail();
        $absensi = $kelas->siswa->values()->map(fn ($siswa, $indeks) => [
            'id_siswa' => $siswa->id_siswa,
            'status' => $indeks % 2 === 0 ? 'hadir' : 'izin',
            'keterangan' => "Catatan {$indeks}",
        ])->all();

        $this->actingAs($pengajar)->get(route('absensi.bulk.index', [
            'id_kelas' => $kelas->id_kelas,
            'tanggal_pertemuan' => $tanggal,
            'id_sesi' => $session->id_sesi,
        ]))
            ->assertOk()
            ->assertViewHas('session', fn ($loaded) => $loaded->is($session))
            ->assertViewHas('daftarSiswa', fn ($daftar) => $daftar->count() === $kelas->siswa->count());

        $url = route('absensi.bulk.store');
        $this->actingAs($pengajar)->post($url, [
            'id_kelas' => $kelas->id_kelas,
            'tanggal_pertemuan' => $tanggal,
            'id_sesi' => $session->id_sesi,
            'attendances' => $absensi,
        ])->assertRedirect(route('absensi.index', [
            'id_kelas' => $kelas->id_kelas,
            'tanggal_dari' => $tanggal,
            'tanggal_sampai' => $tanggal,
            'id_sesi' => $session->id_sesi,
        ]));

        $this->assertSame($kelas->siswa->count(), Absensi::where('id_kelas', $kelas->id_kelas)
            ->where('tanggal_pertemuan', $tanggal)
            ->count());

        $absensi[0]['status'] = 'sakit';
        $absensi[0]['keterangan'] = 'Diperbarui melalui lembar presensi.';
        $this->actingAs($pengajar)->post($url, [
            'id_kelas' => $kelas->id_kelas,
            'tanggal_pertemuan' => $tanggal,
            'id_sesi' => $session->id_sesi,
            'attendances' => $absensi,
        ])->assertRedirect();

        $this->assertSame($kelas->siswa->count(), Absensi::where('id_sesi', $session->id_sesi)
            ->count());
        $this->assertDatabaseHas('absensi', [
            'id_kelas' => $kelas->id_kelas,
            'id_sesi' => $session->id_sesi,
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

        $this->actingAs($pengajar)->post(route('absensi.sessions.store'), [
            'id_kelas' => $kelasLain->id_kelas,
            'tanggal_pertemuan' => '2040-04-21',
            'nama' => 'Sesi Tidak Diizinkan',
        ])->assertNotFound();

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

    public function test_satu_kelas_dapat_mengambil_absensi_untuk_dua_sesi_di_tanggal_yang_sama(): void
    {
        $pengajar = Pengguna::where('peran', 'pengajar')->firstOrFail();
        $kelas = Kelas::where('id_pengajar', $pengajar->pengajar->id_pengajar)
            ->with('siswa')
            ->firstOrFail();
        $tanggal = '2040-05-01';
        $sesi = collect(['Aljabar Pagi', 'Geometri Siang'])->map(function ($nama) use (
            $pengajar,
            $kelas,
            $tanggal
        ) {
            $this->actingAs($pengajar)->post(route('absensi.sessions.store'), [
                'id_kelas' => $kelas->id_kelas,
                'tanggal_pertemuan' => $tanggal,
                'nama' => $nama,
            ])->assertRedirect();

            return SesiAbsensi::where('id_kelas', $kelas->id_kelas)
                ->whereDate('tanggal_pertemuan', $tanggal)
                ->where('nama', $nama)
                ->firstOrFail();
        });

        foreach ($sesi as $session) {
            $payload = $kelas->siswa->map(fn ($siswa) => [
                'id_siswa' => $siswa->id_siswa,
                'status' => 'hadir',
                'keterangan' => $session->nama,
            ])->all();

            $this->actingAs($pengajar)->post(route('absensi.bulk.store'), [
                'id_kelas' => $kelas->id_kelas,
                'tanggal_pertemuan' => $tanggal,
                'id_sesi' => $session->id_sesi,
                'attendances' => $payload,
            ])->assertRedirect();
        }

        $this->assertSame(
            2 * $kelas->siswa->count(),
            Absensi::where('id_kelas', $kelas->id_kelas)->whereDate('tanggal_pertemuan', $tanggal)->count()
        );
        foreach ($sesi as $session) {
            $this->assertSame($kelas->siswa->count(), Absensi::where('id_sesi', $session->id_sesi)->count());
        }
    }

    public function test_sesi_yang_sama_tidak_dapat_dibuat_dua_kali_pada_tanggal_yang_sama(): void
    {
        $pengajar = Pengguna::where('peran', 'pengajar')->firstOrFail();
        $kelas = Kelas::where('id_pengajar', $pengajar->pengajar->id_pengajar)->firstOrFail();
        $payload = [
            'id_kelas' => $kelas->id_kelas,
            'tanggal_pertemuan' => '2040-05-02',
            'nama' => 'Fisika Dasar',
        ];

        $this->actingAs($pengajar)->post(route('absensi.sessions.store'), $payload)->assertRedirect();
        $this->actingAs($pengajar)->from(route('absensi.bulk.index', [
            'id_kelas' => $kelas->id_kelas,
            'tanggal_pertemuan' => $payload['tanggal_pertemuan'],
        ]))->post(route('absensi.sessions.store'), $payload)
            ->assertRedirect()
            ->assertSessionHasErrors('nama');

        $this->assertSame(1, SesiAbsensi::where('id_kelas', $kelas->id_kelas)
            ->whereDate('tanggal_pertemuan', $payload['tanggal_pertemuan'])
            ->where('nama', $payload['nama'])
            ->count());
    }
}
