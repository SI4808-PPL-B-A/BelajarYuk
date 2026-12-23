<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\SesiAbsensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Pbi14AbsensiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_rekap_presensi_mengikuti_filter_kelas_tanggal_dan_status(): void
    {
        $kelas = Kelas::with('siswa')->firstOrFail();
        $siswa = $kelas->siswa->take(2)->values();
        $this->assertCount(2, $siswa);

        foreach (['hadir', 'izin'] as $indeks => $status) {
            Absensi::create([
                'id_kelas' => $kelas->id_kelas,
                'id_siswa' => $siswa[$indeks]->id_siswa,
                'tanggal_pertemuan' => '2040-04-15',
                'status' => $status,
                'keterangan' => 'Catatan tes rekap',
            ]);
        }

        $admin = Pengguna::where('peran', 'admin')->firstOrFail();
        $url = '/absensi?'.http_build_query([
            'id_kelas' => $kelas->id_kelas,
            'tanggal_dari' => '2040-04-15',
            'tanggal_sampai' => '2040-04-15',
        ]);

        $this->actingAs($admin)->get($url)
            ->assertOk()
            ->assertSee(route('attendance.index'))
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 2)
            ->assertViewHas('rekapPresensi', fn ($rekap) => (int) $rekap->total === 2
                && (int) $rekap->hadir === 1
                && (int) $rekap->izin === 1
                && (float) $rekap->persentase_hadir === 50.0);

        $this->actingAs($admin)->get($url.'&status=hadir')
            ->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 1)
            ->assertViewHas('rekapPresensi', fn ($rekap) => (int) $rekap->total === 1
                && (int) $rekap->hadir === 1
                && (int) $rekap->izin === 0
                && (float) $rekap->persentase_hadir === 100.0);
    }

    public function test_ekspor_presensi_mengikuti_filter_dan_hanya_tersedia_bagi_pengajar_dan_admin(): void
    {
        $kelas = Kelas::with('siswa.pengguna')->firstOrFail();
        $siswa = $kelas->siswa->take(2)->values();
        $this->assertCount(2, $siswa);

        foreach (['hadir', 'izin'] as $indeks => $status) {
            Absensi::create([
                'id_kelas' => $kelas->id_kelas,
                'id_siswa' => $siswa[$indeks]->id_siswa,
                'tanggal_pertemuan' => '2040-04-20',
                'status' => $status,
                'keterangan' => 'Laporan filter',
            ]);
        }

        $admin = Pengguna::where('peran', 'admin')->firstOrFail();
        $response = $this->actingAs($admin)->get(route('absensi.export', [
            'id_kelas' => $kelas->id_kelas,
            'tanggal_dari' => '2040-04-20',
            'tanggal_sampai' => '2040-04-20',
            'status' => 'hadir',
        ]))
            ->assertOk()
            ->assertDownload('laporan-presensi.csv');
        $csv = $response->streamedContent();

        $this->assertStringContainsString('Kelas;Siswa;Sesi;"Tanggal Pertemuan";Status;Keterangan', $csv);
        $this->assertStringContainsString($siswa[0]->pengguna->nama, $csv);
        $this->assertStringNotContainsString($siswa[1]->pengguna->nama, $csv);

        $siswaLogin = Pengguna::where('peran', 'siswa')->firstOrFail();
        $this->actingAs($siswaLogin)->get(route('absensi.export'))->assertForbidden();
    }

    public function test_rekap_siswa_hanya_menghitung_absensi_miliknya(): void
    {
        $pengguna = Pengguna::where('peran', 'siswa')->firstOrFail();
        $siswaSaya = $pengguna->siswa;
        $kelas = Kelas::whereHas('siswa', fn ($query) => $query->where('siswa.id_siswa', $siswaSaya->id_siswa))
            ->firstOrFail();
        $siswaLain = $kelas->siswa()
            ->where('siswa.id_siswa', '<>', $siswaSaya->id_siswa)
            ->firstOrFail();

        foreach ([[$siswaSaya->id_siswa, 'hadir'], [$siswaLain->id_siswa, 'alpa']] as [$idSiswa, $status]) {
            Absensi::create([
                'id_kelas' => $kelas->id_kelas,
                'id_siswa' => $idSiswa,
                'tanggal_pertemuan' => '2040-04-16',
                'status' => $status,
                'keterangan' => 'Catatan tes cakupan',
            ]);
        }

        $url = '/absensi?'.http_build_query([
            'id_kelas' => $kelas->id_kelas,
            'tanggal_dari' => '2040-04-16',
            'tanggal_sampai' => '2040-04-16',
        ]);

        $this->actingAs($pengguna)->get($url)
            ->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 1)
            ->assertViewHas('rekapPresensi', fn ($rekap) => (int) $rekap->total === 1
                && (int) $rekap->hadir === 1
                && (int) $rekap->alpa === 0);
    }

    public function test_pengajar_hanya_melihat_absensi_dari_kelas_yang_diajar(): void
    {
        $pengajar = Pengguna::where('peran', 'pengajar')->firstOrFail();
        $kelasDiajar = Kelas::where('id_pengajar', $pengajar->pengajar->id_pengajar)->firstOrFail();
        $kelasLain = Kelas::where('id_pengajar', '<>', $pengajar->pengajar->id_pengajar)->firstOrFail();
        $siswa = $kelasDiajar->siswa()->firstOrFail();

        DB::table('anggota_kelas')->insertOrIgnore([
            'id_kelas' => $kelasLain->id_kelas,
            'id_siswa' => $siswa->id_siswa,
        ]);
        foreach ([$kelasDiajar, $kelasLain] as $kelas) {
            Absensi::create([
                'id_kelas' => $kelas->id_kelas,
                'id_siswa' => $siswa->id_siswa,
                'tanggal_pertemuan' => '2040-04-17',
                'status' => 'hadir',
                'keterangan' => 'Catatan uji batas kelas',
            ]);
        }

        $this->actingAs($pengajar)->get('/absensi?'.http_build_query([
            'tanggal_dari' => '2040-04-17',
            'tanggal_sampai' => '2040-04-17',
        ]))
            ->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 1)
            ->assertViewHas('rekapPresensi', fn ($rekap) => (int) $rekap->total === 1);
    }

    public function test_pengajar_tidak_dapat_mencatat_siswa_di_kelas_lain_atau_siswa_nonanggota(): void
    {
        $pengajar = Pengguna::where('peran', 'pengajar')->firstOrFail();
        $kelasDiajar = Kelas::where('id_pengajar', $pengajar->pengajar->id_pengajar)->firstOrFail();
        $kelasLain = Kelas::where('id_pengajar', '<>', $pengajar->pengajar->id_pengajar)->firstOrFail();
        $siswaDiajar = $kelasDiajar->siswa()->firstOrFail();
        $session = SesiAbsensi::create([
            'id_kelas' => $kelasDiajar->id_kelas,
            'tanggal_pertemuan' => '2040-04-18',
            'nama' => 'Sesi Tes Akses',
            'created_by' => $pengajar->id_pengguna,
        ]);
        $siswaNonanggota = \App\Models\Siswa::whereNotIn(
            'id_siswa',
            DB::table('anggota_kelas')->where('id_kelas', $kelasDiajar->id_kelas)->select('id_siswa')
        )->firstOrFail();

        $payload = [
            'id_siswa' => $siswaDiajar->id_siswa,
            'tanggal_pertemuan' => '2040-04-18',
            'id_sesi' => $session->id_sesi,
            'status' => 'hadir',
        ];
        $this->actingAs($pengajar)->from('/absensi/baru')->post('/absensi', $payload + [
            'id_kelas' => $kelasLain->id_kelas,
        ])->assertNotFound();

        $this->actingAs($pengajar)->from('/absensi/baru')->post('/absensi', array_merge($payload, [
            'id_kelas' => $kelasDiajar->id_kelas,
            'id_siswa' => $siswaNonanggota->id_siswa,
        ]))->assertSessionHasErrors('id_siswa');

        $this->assertDatabaseMissing('absensi', [
            'id_kelas' => $kelasDiajar->id_kelas,
            'id_siswa' => $siswaNonanggota->id_siswa,
            'tanggal_pertemuan' => '2040-04-18',
        ]);
    }

    public function test_absensi_ganda_untuk_siswa_kelas_dan_tanggal_yang_sama_ditolak(): void
    {
        $pengajar = Pengguna::where('peran', 'pengajar')->firstOrFail();
        $kelas = Kelas::where('id_pengajar', $pengajar->pengajar->id_pengajar)->firstOrFail();
        $siswa = $kelas->siswa()->firstOrFail();
        $session = SesiAbsensi::create([
            'id_kelas' => $kelas->id_kelas,
            'tanggal_pertemuan' => '2040-04-19',
            'nama' => 'Sesi Duplikat',
            'created_by' => $pengajar->id_pengguna,
        ]);
        $data = [
            'id_kelas' => $kelas->id_kelas,
            'id_siswa' => $siswa->id_siswa,
            'tanggal_pertemuan' => '2040-04-19',
            'id_sesi' => $session->id_sesi,
            'status' => 'hadir',
        ];

        $this->actingAs($pengajar)->post('/absensi', $data)->assertRedirect();
        $this->actingAs($pengajar)->from('/absensi/baru')
            ->post('/absensi', $data)
            ->assertSessionHasErrors('id_sesi');

        $this->assertSame(1, Absensi::where($data)->count());
    }

    public function test_rekap_dan_ekspor_dapat_dibatasi_ke_sesi_tertentu(): void
    {
        $kelas = Kelas::with('siswa.pengguna')->firstOrFail();
        $siswa = $kelas->siswa->take(2)->values();
        $this->assertCount(2, $siswa);
        $tanggal = '2040-04-22';
        $sesiPagi = SesiAbsensi::create([
            'id_kelas' => $kelas->id_kelas,
            'tanggal_pertemuan' => $tanggal,
            'nama' => 'Matematika Pagi',
        ]);
        $sesiSiang = SesiAbsensi::create([
            'id_kelas' => $kelas->id_kelas,
            'tanggal_pertemuan' => $tanggal,
            'nama' => 'Sains Siang',
        ]);
        foreach ([[$sesiPagi, $siswa[0], 'hadir'], [$sesiSiang, $siswa[1], 'izin']] as [$session, $student, $status]) {
            Absensi::create([
                'id_kelas' => $kelas->id_kelas,
                'id_sesi' => $session->id_sesi,
                'id_siswa' => $student->id_siswa,
                'tanggal_pertemuan' => $tanggal,
                'status' => $status,
                'keterangan' => 'Catatan sesi',
            ]);
        }

        $admin = Pengguna::where('peran', 'admin')->firstOrFail();
        $this->actingAs($admin)->get(route('absensi.index', ['id_sesi' => $sesiPagi->id_sesi]))
            ->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 1)
            ->assertViewHas('rekapPresensi', fn ($rekap) => (int) $rekap->hadir === 1
                && (int) $rekap->izin === 0);

        $response = $this->actingAs($admin)->get(route('absensi.export', ['id_sesi' => $sesiPagi->id_sesi]))
            ->assertOk()
            ->assertDownload('laporan-presensi.csv');
        $csv = $response->streamedContent();

        $this->assertStringContainsString('Matematika Pagi', $csv);
        $this->assertStringNotContainsString('Sains Siang', $csv);
    }

    public function test_pembaruan_absensi_mengizinkan_baris_sendiri_dan_menolak_duplikat_sesi_siswa_lain(): void
    {
        $pengajar = Pengguna::where('peran', 'pengajar')->firstOrFail();
        $kelas = Kelas::where('id_pengajar', $pengajar->pengajar->id_pengajar)
            ->with('siswa')
            ->firstOrFail();
        $siswa = $kelas->siswa->take(2)->values();
        $this->assertCount(2, $siswa);

        $tanggal = '2040-04-25';
        $session = SesiAbsensi::create([
            'id_kelas' => $kelas->id_kelas,
            'tanggal_pertemuan' => $tanggal,
            'nama' => 'Sesi Uji Ubah',
            'created_by' => $pengajar->id_pengguna,
        ]);

        $absensiPertama = Absensi::create([
            'id_kelas' => $kelas->id_kelas,
            'id_sesi' => $session->id_sesi,
            'id_siswa' => $siswa[0]->id_siswa,
            'tanggal_pertemuan' => $tanggal,
            'status' => 'hadir',
        ]);
        $absensiKedua = Absensi::create([
            'id_kelas' => $kelas->id_kelas,
            'id_sesi' => $session->id_sesi,
            'id_siswa' => $siswa[1]->id_siswa,
            'tanggal_pertemuan' => $tanggal,
            'status' => 'izin',
        ]);

        $this->actingAs($pengajar)->put("/absensi/{$absensiPertama->id_absensi}", [
            'id_kelas' => $kelas->id_kelas,
            'id_sesi' => $session->id_sesi,
            'id_siswa' => $siswa[0]->id_siswa,
            'tanggal_pertemuan' => $tanggal,
            'status' => 'sakit',
            'keterangan' => 'Surat dokter menyusul',
        ])->assertRedirect();

        $this->assertSame('sakit', $absensiPertama->fresh()->status);

        $this->actingAs($pengajar)
            ->from("/absensi/{$absensiKedua->id_absensi}/ubah")
            ->put("/absensi/{$absensiKedua->id_absensi}", [
                'id_kelas' => $kelas->id_kelas,
                'id_sesi' => $session->id_sesi,
                'id_siswa' => $siswa[0]->id_siswa,
                'tanggal_pertemuan' => $tanggal,
                'status' => 'hadir',
            ])
            ->assertSessionHasErrors('id_sesi');

        $this->assertSame((int) $siswa[1]->id_siswa, (int) $absensiKedua->fresh()->id_siswa);
    }

    public function test_formulir_absensi_pengajar_hanya_menampilkan_opsi_sesi_kelas_yang_diampu(): void
    {
        $pengajar = Pengguna::where('peran', 'pengajar')->firstOrFail();
        $kelasDiajar = Kelas::where('id_pengajar', $pengajar->pengajar->id_pengajar)->firstOrFail();
        $kelasLain = Kelas::where('id_pengajar', '<>', $pengajar->pengajar->id_pengajar)->firstOrFail();

        $sesiSendiri = SesiAbsensi::create([
            'id_kelas' => $kelasDiajar->id_kelas,
            'tanggal_pertemuan' => '2040-04-26',
            'nama' => 'Sesi Milik Pengajar',
        ]);
        $sesiLain = SesiAbsensi::create([
            'id_kelas' => $kelasLain->id_kelas,
            'tanggal_pertemuan' => '2040-04-26',
            'nama' => 'Sesi Pengajar Lain',
        ]);

        $opsi = $this->actingAs($pengajar)
            ->get('/absensi/baru')
            ->assertOk()
            ->viewData('opsi');

        $this->assertArrayHasKey($sesiSendiri->id_sesi, $opsi['id_sesi'] ?? []);
        $this->assertArrayNotHasKey($sesiLain->id_sesi, $opsi['id_sesi'] ?? []);
    }
}
