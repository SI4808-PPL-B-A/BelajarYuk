<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Mengunci perbaikan tampilan Sprint 1: data hanya terlihat pada kelas yang
 * benar, dropdown memakai nama, jam gaya Indonesia 24 jam, dan sidebar bersih.
 */
class PerbaikanTampilanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function akun(string $email): Pengguna
    {
        return Pengguna::where('email', $email)->firstOrFail();
    }

    public function test_siswa_hanya_melihat_materi_kelasnya_sendiri(): void
    {
        $nadia = $this->akun('nadia@belajaryuk.test');
        $kelasNadia = DB::table('anggota_kelas')->where('id_siswa', $nadia->siswa->id_siswa)->pluck('id_kelas')->all();
        $mapelNadia = DB::table('kelas')->whereIn('id_kelas', $kelasNadia)->pluck('id_mapel')->all();

        $milikNadia = DB::table('materi')
            ->join('topik', 'topik.id_topik', '=', 'materi.id_topik')
            ->join('bab', 'bab.id_bab', '=', 'topik.id_bab')
            ->whereIn('bab.id_mapel', $mapelNadia)->pluck('materi.id_materi')->all();
        $diLuarNadia = DB::table('materi')
            ->join('topik', 'topik.id_topik', '=', 'materi.id_topik')
            ->join('bab', 'bab.id_bab', '=', 'topik.id_bab')
            ->whereNotIn('bab.id_mapel', $mapelNadia)->pluck('materi.id_materi')->all();

        $response = $this->actingAs($nadia)->get('/materi');
        $response->assertOk();

        foreach ($milikNadia as $id) {
            $response->assertSee('/materi/'.$id, false);
        }

        $this->assertNotEmpty($diLuarNadia, 'Seeder harus menyisakan materi dari jenjang lain.');
        foreach ($diLuarNadia as $id) {
            $response->assertDontSee('/materi/'.$id, false);
        }
    }

    public function test_pilihan_dropdown_memakai_nama_bukan_nis(): void
    {
        $pengajar = $this->akun('sari@belajaryuk.test');
        $nadia = $this->akun('nadia@belajaryuk.test');

        $form = $this->actingAs($pengajar)->get('/absensi/baru');
        $form->assertOk()->assertSee($nadia->nama);

        $opsi = collect(explode("\n", $form->content()))
            ->filter(fn ($l) => str_contains($l, '<option value='))->implode("\n");
        $this->assertStringNotContainsString($nadia->siswa->nis, $opsi);

        $idKelas = DB::table('kelas')->where('id_pengajar', $pengajar->pengajar->id_pengajar)->value('id_kelas');
        $this->actingAs($pengajar)->get('/kelas/'.$idKelas)
            ->assertOk()->assertSee('Nadia Rahmawati');
    }

    public function test_waktu_ditampilkan_gaya_indonesia_dua_puluh_empat_jam(): void
    {
        $html = $this->actingAs($this->akun('admin@belajaryuk.test'))->get('/materi')->content();

        $this->assertMatchesRegularExpression(
            '/\d{1,2} (Jan|Feb|Mar|Apr|Mei|Jun|Jul|Agu|Sep|Okt|Nov|Des) \d{4} \d{2}\.\d{2}/', $html);
        $this->assertStringNotContainsString('AM', $html);
        $this->assertStringNotContainsString('PM', $html);
    }

    public function test_menu_samping_menampilkan_menu_bersih_tanpa_label_pbi_dan_pic(): void
    {
        $html = $this->actingAs($this->akun('admin@belajaryuk.test'))->get('/beranda')->content();

        // Pastikan seluruh menu modul tampil dengan nama bersih.
        foreach ([
            'Kelola Pengguna',
            'Dashboard Akademik',
            'Data Induk Akademik',
            'Pengumpulan Jawaban',
            'Kuis dan Ujian',
            'Nilai Siswa',
            'Presensi Kehadiran',
            'Catatan Perkembangan',
            'Forum Kelas',
            'Kelola Pengumuman',
        ] as $teksAktif) {
            $this->assertStringContainsString($teksAktif, $html);
        }

        // Pastikan tidak ada label internal PBI/INF/PIC/Sprint/nama tim pada sidebar.
        $sidebarStart = strpos($html, '<aside class="sidebar"');
        $sidebarEnd = strpos($html, '</aside>', $sidebarStart);
        $sidebar = substr($html, $sidebarStart, $sidebarEnd - $sidebarStart);

        foreach ([
            'PBI-', 'INF-', 'PIC:', 'Penanggung Jawab', 'Sprint 1', 'Sprint 2',
            'Tiara Nurul Islami', 'Ramdani Cahyo Bagaskara', 'Muhammad Manhal Syariffudin',
            'Bayu Samudera', 'Hans Dhika Slamet', 'Ahmad Dzakki Nafiis Naaaifah', 'Zacky Dhaffary',
        ] as $labelInternal) {
            $this->assertStringNotContainsString($labelInternal, $sidebar);
        }
    }

    public function test_menu_penilaian_menampilkan_tautan_pbi_13_sampai_15_untuk_pengajar(): void
    {
        $html = $this->actingAs($this->akun('sari@belajaryuk.test'))->get('/beranda')->content();

        $this->assertStringContainsString('href="'.route('grades.index').'"', $html);
        $this->assertStringContainsString('href="'.route('absensi.index').'"', $html);
        $this->assertStringContainsString('href="'.route('progress-notes.index').'"', $html);
    }

    public function test_pbi_13_sampai_15_hanya_muncul_di_grup_penilaian_dan_pemantauan(): void
    {
        foreach (['admin@belajaryuk.test', 'sari@belajaryuk.test'] as $email) {
            $html = $this->actingAs($this->akun($email))->get('/beranda')->content();
            $quickRoomStart = strpos($html, 'data-grup-id="ruang-cepat"');
            $penilaianStart = strpos($html, 'data-grup-id="penilaian-dan-pemantauan"');

            $this->assertNotFalse($quickRoomStart);
            $this->assertNotFalse($penilaianStart);
            $this->assertGreaterThan($quickRoomStart, $penilaianStart);

            $quickRoomEnd = strpos($html, '</details>', $quickRoomStart);
            $penilaianEnd = strpos($html, '</details>', $penilaianStart);
            $quickRoom = substr($html, $quickRoomStart, $quickRoomEnd - $quickRoomStart);
            $penilaian = substr($html, $penilaianStart, $penilaianEnd - $penilaianStart);

            foreach (['Nilai Siswa', 'Presensi Kehadiran', 'Catatan Perkembangan'] as $label) {
                $this->assertStringNotContainsString($label, $quickRoom);
                $this->assertStringContainsString($label, $penilaian);
            }
        }
    }
}
