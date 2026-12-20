<?php

namespace Tests\Feature;

use App\Models\Bab;
use App\Models\JawabanKuis;
use App\Models\JenjangPendidikan;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\KunciJawaban;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\Topik;
use App\Models\User;
use App\Support\EvaluasiHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Pbi12KuisUjianTest extends TestCase
{
    use RefreshDatabase;

    private User $pengajar;
    private User $siswa;
    private Kelas $kelas;
    private MataPelajaran $mapel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengajar = User::factory()->create(['role' => 'pengajar', 'name' => 'Pak Bayu']);
        $this->siswa = User::factory()->create(['role' => 'siswa', 'name' => 'Nadia Siswa']);

        $jenjang = JenjangPendidikan::create(['nama' => 'SMP', 'urutan' => 1]);
        $this->mapel = MataPelajaran::create([
            'kode'       => 'MTK-SMP',
            'nama'       => 'Matematika SMP',
            'id_jenjang' => $jenjang->id_jenjang,
        ]);

        $pengajarModel = EvaluasiHelper::resolvePengajar($this->pengajar);
        $this->kelas = Kelas::create([
            'nama'         => 'Kelas 8A',
            'id_mapel'     => $this->mapel->id_mapel,
            'id_pengajar'  => $pengajarModel->id_pengajar,
            'tahun_ajaran' => '2026/2027',
            'kuota'        => 30,
            'status_aktif' => true,
        ]);

        $siswaModel = EvaluasiHelper::resolveSiswa($this->siswa);
        DB::table('anggota_kelas')->insert([
            'id_kelas'       => $this->kelas->id_kelas,
            'id_siswa'       => $siswaModel->id_siswa,
            'bergabung_pada' => now(),
        ]);
    }

    public function test_pengajar_dapat_membuat_kuis_dan_siswa_ditolak(): void
    {
        $payload = [
            'judul'        => 'Kuis Persamaan Linear',
            'id_kelas'     => $this->kelas->id_kelas,
            'mulai_pada'   => now()->subHour()->format('Y-m-d H:i:s'),
            'selesai_pada' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'status'       => 'aktif',
        ];

        $this->actingAs($this->siswa)->post(route('kuis.store'), $payload)->assertStatus(403);

        $response = $this->actingAs($this->pengajar)->post(route('kuis.store'), $payload);
        $kuis = Kuis::where('judul', 'Kuis Persamaan Linear')->firstOrFail();
        $response->assertRedirect(route('kuis.soal.index', $kuis));

        // Validasi selesai_pada harus setelah mulai_pada
        $this->actingAs($this->pengajar)->post(route('kuis.store'), [
            'judul'        => 'Kuis Jadwal Salah',
            'id_kelas'     => $this->kelas->id_kelas,
            'mulai_pada'   => now()->addDays(3)->format('Y-m-d H:i:s'),
            'selesai_pada' => now()->addDay()->format('Y-m-d H:i:s'),
            'status'       => 'draf',
        ])->assertSessionHasErrors('selesai_pada');
    }

    public function test_pengajar_dapat_melampirkan_membuat_dan_melepas_butir_soal(): void
    {
        $pengajarModel = EvaluasiHelper::resolvePengajar($this->pengajar);
        $kuis = Kuis::create([
            'id_kelas'    => $this->kelas->id_kelas,
            'id_pengajar' => $pengajarModel->id_pengajar,
            'judul'       => 'Kuis Kelola Soal',
            'status'      => 'draf',
        ]);

        // Soal dari bank soal
        $soalBank = Soal::create([
            'id_mapel'   => $this->mapel->id_mapel,
            'tipe'       => 'benar_salah',
            'pernyataan' => '2 + 2 = 4 adalah pernyataan benar.',
            'versi'      => 1,
            'status'     => 'aktif',
        ]);
        KunciJawaban::create(['id_soal' => $soalBank->id_soal, 'jawaban_benar' => 'Benar']);

        $this->actingAs($this->pengajar)->post(route('kuis.soal.attach', $kuis), [
            'id_soal' => $soalBank->id_soal,
            'bobot'   => 30,
            'urutan'  => 1,
        ])->assertRedirect(route('kuis.soal.index', $kuis));

        // Buat soal cepat + kunci jawaban sekaligus
        $this->actingAs($this->pengajar)->post(route('kuis.soal.create', $kuis), [
            'id_mapel'      => $this->mapel->id_mapel,
            'tipe'          => 'pilihan_ganda',
            'pernyataan'    => 'Berapakah hasil 5 x 3?',
            'opsi_a'        => '10',
            'opsi_b'        => '15',
            'opsi_c'        => '20',
            'opsi_d'        => '25',
            'jawaban_benar' => 'B',
            'pembahasan'    => '5 x 3 = 15',
            'bobot'         => 70,
        ])->assertRedirect(route('kuis.soal.index', $kuis));

        $kuis->refresh();
        $this->assertCount(2, $kuis->soal);
        $this->assertSame(100, $kuis->totalBobot());

        // Lepas soal pertama
        $this->actingAs($this->pengajar)->delete(route('kuis.soal.detach', [$kuis, $soalBank]))
            ->assertRedirect(route('kuis.soal.index', $kuis));
        $this->assertCount(1, $kuis->fresh()->soal);
    }

    public function test_siswa_mengerjakan_kuis_auto_grading_dan_penilaian_manual_uraian(): void
    {
        $pengajarModel = EvaluasiHelper::resolvePengajar($this->pengajar);
        $kuis = Kuis::create([
            'id_kelas'     => $this->kelas->id_kelas,
            'id_pengajar'  => $pengajarModel->id_pengajar,
            'judul'        => 'Ujian Campuran',
            'mulai_pada'   => now()->subHour(),
            'selesai_pada' => now()->addHours(4),
            'status'       => 'aktif',
        ]);

        $pg = Soal::create([
            'id_mapel'   => $this->mapel->id_mapel,
            'tipe'       => 'pilihan_ganda',
            'pernyataan' => "Hasil 6 + 4?\nA. 8\nB. 10\nC. 12\nD. 14",
            'versi'      => 1,
            'status'     => 'aktif',
        ]);
        KunciJawaban::create(['id_soal' => $pg->id_soal, 'jawaban_benar' => 'B']);

        $isian = Soal::create([
            'id_mapel'   => $this->mapel->id_mapel,
            'tipe'       => 'isian',
            'pernyataan' => 'Ibu kota Indonesia saat ini?',
            'versi'      => 1,
            'status'     => 'aktif',
        ]);
        KunciJawaban::create(['id_soal' => $isian->id_soal, 'jawaban_benar' => 'Jakarta']);

        $uraian = Soal::create([
            'id_mapel'   => $this->mapel->id_mapel,
            'tipe'       => 'uraian',
            'pernyataan' => 'Jelaskan konsep aljabar.',
            'versi'      => 1,
            'status'     => 'aktif',
        ]);

        $kuis->soal()->attach([
            $pg->id_soal     => ['bobot' => 30, 'urutan' => 1],
            $isian->id_soal  => ['bobot' => 30, 'urutan' => 2],
            $uraian->id_soal => ['bobot' => 40, 'urutan' => 3],
        ]);

        $this->actingAs($this->siswa)->get(route('kuis.kerjakan', $kuis))
            ->assertOk()
            ->assertSee('Ujian Campuran');

        $this->actingAs($this->siswa)->post(route('kuis.submit', $kuis), [
            'jawaban' => [
                $pg->id_soal     => 'b', // case-insensitive match
                $isian->id_soal  => 'Bandung', // salah
                $uraian->id_soal => 'Aljabar adalah cabang matematika tentang simbol dan aturan manipulasinya.',
            ],
        ])->assertRedirect(route('kuis.hasil', $kuis));

        $this->assertDatabaseHas('jawaban_kuis', [
            'id_kuis' => $kuis->id_kuis,
            'id_soal' => $pg->id_soal,
            'skor'    => 30.0,
        ]);
        $this->assertDatabaseHas('jawaban_kuis', [
            'id_kuis' => $kuis->id_kuis,
            'id_soal' => $isian->id_soal,
            'skor'    => 0.0,
        ]);

        $jwbUraian = JawabanKuis::where('id_kuis', $kuis->id_kuis)
            ->where('id_soal', $uraian->id_soal)
            ->firstOrFail();
        $this->assertNull($jwbUraian->skor);

        // Siswa tidak boleh kirim dua kali
        $this->actingAs($this->siswa)->post(route('kuis.submit', $kuis), ['jawaban' => []])
            ->assertRedirect(route('kuis.hasil', $kuis));

        // Siswa ditolak memberi nilai
        $this->actingAs($this->siswa)->patch(route('kuis.jawaban.nilai', [$kuis, $jwbUraian]), [
            'skor' => 40,
        ])->assertStatus(403);

        // Pengajar memberi nilai uraian manual
        $this->actingAs($this->pengajar)->patch(route('kuis.jawaban.nilai', [$kuis, $jwbUraian]), [
            'skor'      => 35,
            'penilaian' => 'Penjelasan sangat baik.',
        ])->assertRedirect(route('kuis.hasil', $kuis));

        $jwbUraian->refresh();
        $this->assertSame(35.0, (float) $jwbUraian->skor);
        $this->assertSame('Penjelasan sangat baik.', $jwbUraian->penilaian);
    }

    public function test_pengajar_mengubah_jadwal_dan_aturan_hapus_kuis(): void
    {
        $pengajarModel = EvaluasiHelper::resolvePengajar($this->pengajar);
        $kuisDraf = Kuis::create([
            'id_kelas'    => $this->kelas->id_kelas,
            'id_pengajar' => $pengajarModel->id_pengajar,
            'judul'       => 'Kuis Draf',
            'status'      => 'draf',
        ]);

        $this->actingAs($this->pengajar)->put(route('kuis.update', $kuisDraf), [
            'judul'        => 'Kuis Draf Diperbarui',
            'id_kelas'     => $this->kelas->id_kelas,
            'mulai_pada'   => now()->subDay()->format('Y-m-d H:i:s'),
            'selesai_pada' => now()->addDay()->format('Y-m-d H:i:s'),
            'status'       => 'aktif',
        ])->assertRedirect(route('kuis.index'));

        $this->assertDatabaseHas('kuis', [
            'id_kuis' => $kuisDraf->id_kuis,
            'judul'   => 'Kuis Draf Diperbarui',
            'status'  => 'aktif',
        ]);

        // Tambah soal + jawaban siswa -> saat aktif dihapus, status menjadi selesai (tidak hilang)
        $soal = Soal::create([
            'id_mapel'   => $this->mapel->id_mapel,
            'tipe'       => 'isian',
            'pernyataan' => '1 + 1?',
            'versi'      => 1,
            'status'     => 'aktif',
        ]);
        $kuisDraf->soal()->attach($soal->id_soal, ['bobot' => 10, 'urutan' => 1]);
        $siswaModel = EvaluasiHelper::resolveSiswa($this->siswa);
        JawabanKuis::create([
            'id_kuis'          => $kuisDraf->id_kuis,
            'id_siswa'         => $siswaModel->id_siswa,
            'id_soal'          => $soal->id_soal,
            'pilihan_terpilih' => '2',
            'skor'             => 10,
            'penilaian'        => 'Benar (otomatis)',
        ]);

        $this->actingAs($this->pengajar)->delete(route('kuis.destroy', $kuisDraf))
            ->assertRedirect(route('kuis.index'));
        $this->assertDatabaseHas('kuis', ['id_kuis' => $kuisDraf->id_kuis, 'status' => 'selesai']);

        // Kuis tanpa jawaban bisa dihapus permanen
        $kuisKosong = Kuis::create([
            'id_kelas'    => $this->kelas->id_kelas,
            'id_pengajar' => $pengajarModel->id_pengajar,
            'judul'       => 'Kuis Kosong',
            'status'      => 'draf',
        ]);
        $this->actingAs($this->pengajar)->delete(route('kuis.destroy', $kuisKosong))
            ->assertRedirect(route('kuis.index'));
        $this->assertDatabaseMissing('kuis', ['id_kuis' => $kuisKosong->id_kuis]);
    }

    public function test_pengajar_dapat_mengubah_bobot_urutan_soal_dan_status_cepat_kuis(): void
    {
        $pengajarModel = EvaluasiHelper::resolvePengajar($this->pengajar);
        $kuis = Kuis::create([
            'id_kelas'    => $this->kelas->id_kelas,
            'id_pengajar' => $pengajarModel->id_pengajar,
            'judul'       => 'Kuis Ubah Bobot',
            'status'      => 'draf',
        ]);

        $soal = Soal::create([
            'id_mapel'   => $this->mapel->id_mapel,
            'tipe'       => 'isian',
            'pernyataan' => 'Berapa 9 + 1?',
            'versi'      => 1,
            'status'     => 'aktif',
        ]);
        $kuis->soal()->attach($soal->id_soal, ['bobot' => 10, 'urutan' => 1]);

        $this->actingAs($this->pengajar)->patch(route('kuis.soal.update', [$kuis, $soal]), [
            'bobot'  => 50,
            'urutan' => 2,
        ])->assertRedirect(route('kuis.soal.index', $kuis));

        $this->assertDatabaseHas('kuis_soal', [
            'id_kuis' => $kuis->id_kuis,
            'id_soal' => $soal->id_soal,
            'bobot'   => 50,
            'urutan'  => 2,
        ]);

        $this->actingAs($this->pengajar)->patch(route('kuis.status', $kuis), [
            'status' => 'aktif',
        ])->assertRedirect(route('kuis.index'));

        $this->assertDatabaseHas('kuis', ['id_kuis' => $kuis->id_kuis, 'status' => 'aktif']);
    }

    public function test_pengajar_dapat_menduplikat_kuis_beserta_butir_soalnya(): void
    {
        $pengajarModel = EvaluasiHelper::resolvePengajar($this->pengajar);
        $kuisAsal = Kuis::create([
            'id_kelas'    => $this->kelas->id_kelas,
            'id_pengajar' => $pengajarModel->id_pengajar,
            'judul'       => 'Kuis Paket A',
            'status'      => 'aktif',
        ]);

        $soal = Soal::create([
            'id_mapel'   => $this->mapel->id_mapel,
            'tipe'       => 'benar_salah',
            'pernyataan' => '10 > 5',
            'versi'      => 1,
            'status'     => 'aktif',
        ]);
        $kuisAsal->soal()->attach($soal->id_soal, ['bobot' => 25, 'urutan' => 1]);

        $this->actingAs($this->pengajar)->post(route('kuis.duplikat', $kuisAsal), [
            'id_kelas' => $this->kelas->id_kelas,
            'judul'    => 'Kuis Paket B',
        ])->assertRedirect();

        $salinan = Kuis::where('judul', 'Kuis Paket B')->firstOrFail();
        $this->assertSame('draf', $salinan->status);
        $this->assertCount(1, $salinan->soal);
    }

    public function test_pengajar_dapat_mengekspor_hasil_kuis_csv_dan_siswa_ditolak(): void
    {
        $pengajarModel = EvaluasiHelper::resolvePengajar($this->pengajar);
        $kuis = Kuis::create([
            'id_kelas'    => $this->kelas->id_kelas,
            'id_pengajar' => $pengajarModel->id_pengajar,
            'judul'       => 'Kuis Ekspor CSV',
            'status'      => 'aktif',
        ]);

        $soal = Soal::create([
            'id_mapel'   => $this->mapel->id_mapel,
            'tipe'       => 'isian',
            'pernyataan' => '2 + 3?',
            'versi'      => 1,
            'status'     => 'aktif',
        ]);
        $kuis->soal()->attach($soal->id_soal, ['bobot' => 100, 'urutan' => 1]);

        $siswaModel = EvaluasiHelper::resolveSiswa($this->siswa);
        JawabanKuis::create([
            'id_kuis'          => $kuis->id_kuis,
            'id_siswa'         => $siswaModel->id_siswa,
            'id_soal'          => $soal->id_soal,
            'pilihan_terpilih' => '5',
            'skor'             => 100,
            'penilaian'        => 'Benar (otomatis)',
        ]);

        $this->actingAs($this->siswa)->get(route('kuis.hasil.ekspor', $kuis))->assertStatus(403);

        $res = $this->actingAs($this->pengajar)->get(route('kuis.hasil.ekspor', $kuis));
        $res->assertOk();
        $this->assertStringContainsString('text/csv', (string) $res->headers->get('Content-Type'));
        $this->assertStringContainsString('Nadia Siswa', $res->getContent());
    }

    public function test_siswa_ditolak_mengerjakan_kuis_draf_atau_kadaluarsa(): void
    {
        $pengajarModel = EvaluasiHelper::resolvePengajar($this->pengajar);

        $kuisDraf = Kuis::create([
            'id_kelas'    => $this->kelas->id_kelas,
            'id_pengajar' => $pengajarModel->id_pengajar,
            'judul'       => 'Kuis Belum Terbit',
            'status'      => 'draf',
        ]);
        $this->actingAs($this->siswa)->get(route('kuis.kerjakan', $kuisDraf))
            ->assertRedirect(route('kuis.index'))
            ->assertSessionHas('error');

        $kuisKadaluarsa = Kuis::create([
            'id_kelas'     => $this->kelas->id_kelas,
            'id_pengajar'  => $pengajarModel->id_pengajar,
            'judul'        => 'Kuis Terlewat',
            'mulai_pada'   => now()->subDays(5),
            'selesai_pada' => now()->subDay(),
            'status'       => 'aktif',
        ]);
        $this->actingAs($this->siswa)->get(route('kuis.kerjakan', $kuisKadaluarsa))
            ->assertRedirect(route('kuis.index'))
            ->assertSessionHas('error');
    }

    public function test_siswa_di_luar_kelas_ditolak_mengerjakan_dan_mengirim_kuis(): void
    {
        $siswaLuar = User::factory()->create(['role' => 'siswa', 'name' => 'Siswa Kelas Lain']);
        $pengajarModel = EvaluasiHelper::resolvePengajar($this->pengajar);

        $kuis = Kuis::create([
            'id_kelas'     => $this->kelas->id_kelas,
            'id_pengajar'  => $pengajarModel->id_pengajar,
            'judul'        => 'Kuis Khusus Kelas 8A',
            'mulai_pada'   => now()->subHour(),
            'selesai_pada' => now()->addHours(2),
            'status'       => 'aktif',
        ]);

        $soal = Soal::create([
            'id_mapel'   => $this->mapel->id_mapel,
            'tipe'       => 'isian',
            'pernyataan' => '3 + 4?',
            'versi'      => 1,
            'status'     => 'aktif',
        ]);
        KunciJawaban::create(['id_soal' => $soal->id_soal, 'jawaban_benar' => '7']);
        $kuis->soal()->attach($soal->id_soal, ['bobot' => 100, 'urutan' => 1]);

        $this->actingAs($siswaLuar)->get(route('kuis.index'))
            ->assertOk()
            ->assertDontSee('Kuis Khusus Kelas 8A');

        $this->actingAs($siswaLuar)->get(route('kuis.kerjakan', $kuis))
            ->assertStatus(403);

        $this->actingAs($siswaLuar)->post(route('kuis.submit', $kuis), [
            'jawaban' => [$soal->id_soal => '7'],
        ])->assertStatus(403);

        $this->actingAs($siswaLuar)->get(route('kuis.hasil', $kuis))
            ->assertStatus(403);

        $siswaLuarModel = EvaluasiHelper::resolveSiswa($siswaLuar);
        $this->assertDatabaseMissing('jawaban_kuis', [
            'id_kuis'  => $kuis->id_kuis,
            'id_siswa' => $siswaLuarModel->id_siswa,
        ]);
    }

    public function test_pengajar_lain_ditolak_mengelola_dan_menilai_kuis_milik_rekannya(): void
    {
        $pengajarLain = User::factory()->create(['role' => 'pengajar', 'name' => 'Pengajar Lain']);
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Kurikulum']);
        $pengajarModel = EvaluasiHelper::resolvePengajar($this->pengajar);

        $kuis = Kuis::create([
            'id_kelas'     => $this->kelas->id_kelas,
            'id_pengajar'  => $pengajarModel->id_pengajar,
            'judul'        => 'Kuis Privat Pak Bayu',
            'mulai_pada'   => now()->subHour(),
            'selesai_pada' => now()->addHours(2),
            'status'       => 'aktif',
        ]);

        $soal = Soal::create([
            'id_mapel'   => $this->mapel->id_mapel,
            'tipe'       => 'uraian',
            'pernyataan' => 'Jelaskan konsep teorema Pythagoras.',
            'versi'      => 1,
            'status'     => 'aktif',
        ]);
        $kuis->soal()->attach($soal->id_soal, ['bobot' => 50, 'urutan' => 1]);

        $soalCadangan = Soal::create([
            'id_mapel'   => $this->mapel->id_mapel,
            'tipe'       => 'isian',
            'pernyataan' => 'Berapa 5 + 5?',
            'versi'      => 1,
            'status'     => 'aktif',
        ]);

        $siswaModel = EvaluasiHelper::resolveSiswa($this->siswa);
        $jawaban = JawabanKuis::create([
            'id_kuis'          => $kuis->id_kuis,
            'id_siswa'         => $siswaModel->id_siswa,
            'id_soal'          => $soal->id_soal,
            'pilihan_terpilih' => 'Kuadrat sisi miring sama dengan jumlah kuadrat dua sisi lainnya.',
            'skor'             => null,
            'penilaian'        => 'Menunggu penilaian pengajar',
        ]);

        $this->actingAs($pengajarLain)->get(route('kuis.index'))
            ->assertOk()
            ->assertDontSee('Kuis Privat Pak Bayu');

        $this->actingAs($pengajarLain)->put(route('kuis.update', $kuis), [
            'judul'    => 'Kuis Dibajak',
            'id_kelas' => $this->kelas->id_kelas,
            'status'   => 'draf',
        ])->assertStatus(403);

        $this->actingAs($pengajarLain)->delete(route('kuis.destroy', $kuis))->assertStatus(403);
        $this->actingAs($pengajarLain)->get(route('kuis.soal.index', $kuis))->assertStatus(403);
        $this->actingAs($pengajarLain)->post(route('kuis.soal.attach', $kuis), [
            'id_soal' => $soalCadangan->id_soal,
            'bobot'   => 20,
        ])->assertStatus(403);
        $this->actingAs($pengajarLain)->delete(route('kuis.soal.detach', [$kuis, $soal]))->assertStatus(403);
        $this->actingAs($pengajarLain)->patch(route('kuis.soal.update', [$kuis, $soal]), [
            'bobot'  => 25,
            'urutan' => 1,
        ])->assertStatus(403);
        $this->actingAs($pengajarLain)->patch(route('kuis.status', $kuis), ['status' => 'selesai'])->assertStatus(403);
        $this->actingAs($pengajarLain)->post(route('kuis.duplikat', $kuis), ['id_kelas' => $this->kelas->id_kelas])->assertStatus(403);
        $this->actingAs($pengajarLain)->get(route('kuis.hasil', $kuis))->assertStatus(403);
        $this->actingAs($pengajarLain)->patch(route('kuis.jawaban.nilai', [$kuis, $jawaban]), ['skor' => 45])->assertStatus(403);
        $this->actingAs($pengajarLain)->get(route('kuis.hasil.ekspor', $kuis))->assertStatus(403);

        // Admin tetap diperbolehkan mengakses & mengekspor kuis lintas pengajar
        $this->actingAs($admin)->get(route('kuis.soal.index', $kuis))->assertOk();
        $this->actingAs($admin)->get(route('kuis.hasil', $kuis))->assertOk();
        $this->actingAs($admin)->get(route('kuis.hasil.ekspor', $kuis))->assertOk();
    }

    public function test_kuis_dapat_disimpan_dengan_selesai_pada_tanpa_mulai_pada(): void
    {
        $response = $this->actingAs($this->pengajar)->post(route('kuis.store'), [
            'judul'        => 'Kuis Batas Selesai Saja',
            'id_kelas'     => $this->kelas->id_kelas,
            'mulai_pada'   => null,
            'selesai_pada' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'status'       => 'draf',
        ]);

        $kuis = Kuis::where('judul', 'Kuis Batas Selesai Saja')->firstOrFail();
        $response->assertRedirect(route('kuis.soal.index', $kuis));
        $this->assertNull($kuis->mulai_pada);
        $this->assertNotNull($kuis->selesai_pada);
    }

    public function test_buat_soal_kuis_menolak_topik_lintas_mata_pelajaran(): void
    {
        $pengajarModel = EvaluasiHelper::resolvePengajar($this->pengajar);
        $kuis = Kuis::create([
            'id_kelas'    => $this->kelas->id_kelas,
            'id_pengajar' => $pengajarModel->id_pengajar,
            'judul'       => 'Kuis Validasi Topik',
            'status'      => 'draf',
        ]);

        $mapelLain = MataPelajaran::create([
            'kode'       => 'IPA-SMP-U',
            'nama'       => 'IPA SMP Uji',
            'id_jenjang' => $this->mapel->id_jenjang,
        ]);
        $babLain = Bab::create([
            'id_mapel' => $mapelLain->id_mapel,
            'judul'    => 'Bab Fotosintesis',
            'urutan'   => 1,
        ]);
        $topikLain = Topik::create([
            'id_bab' => $babLain->id_bab,
            'judul'  => 'Reaksi Terang',
            'urutan' => 1,
        ]);

        $this->actingAs($this->pengajar)->post(route('kuis.soal.create', $kuis), [
            'id_mapel'      => $this->mapel->id_mapel,
            'id_topik'      => $topikLain->id_topik,
            'tipe'          => 'isian',
            'pernyataan'    => 'Berapa 2 + 2?',
            'jawaban_benar' => '4',
            'bobot'         => 20,
        ])->assertSessionHasErrors('id_topik');
    }

    public function test_pengajar_dapat_memfilter_bank_soal_di_halaman_kelola_soal_kuis(): void
    {
        $pengajarModel = EvaluasiHelper::resolvePengajar($this->pengajar);
        $kuis = Kuis::create([
            'id_kelas'    => $this->kelas->id_kelas,
            'id_pengajar' => $pengajarModel->id_pengajar,
            'judul'       => 'Kuis Filter Bank Soal',
            'status'      => 'draf',
        ]);

        Soal::create([
            'id_mapel'   => $this->mapel->id_mapel,
            'tipe'       => 'isian',
            'pernyataan' => 'Hitung integral aljabar khusus',
            'versi'      => 1,
            'status'     => 'aktif',
        ]);
        Soal::create([
            'id_mapel'   => $this->mapel->id_mapel,
            'tipe'       => 'uraian',
            'pernyataan' => 'Jelaskan sejarah biologi sel',
            'versi'      => 1,
            'status'     => 'aktif',
        ]);

        $this->actingAs($this->pengajar)
            ->get(route('kuis.soal.index', ['kuis' => $kuis->id_kuis, 'cari_soal' => 'integral', 'tipe_soal' => 'isian']))
            ->assertOk()
            ->assertSee('Hitung integral aljabar khusus')
            ->assertDontSee('Jelaskan sejarah biologi sel');
    }

    public function test_halaman_hasil_dan_csv_menampilkan_predikat_serta_siswa_belum_mengerjakan(): void
    {
        $pengajarModel = EvaluasiHelper::resolvePengajar($this->pengajar);
        $siswaSudah = EvaluasiHelper::resolveSiswa($this->siswa);

        $userBelum = User::factory()->create(['role' => 'siswa', 'name' => 'Raka Belum Kuis']);
        $siswaBelum = EvaluasiHelper::resolveSiswa($userBelum);
        DB::table('anggota_kelas')->insert([
            'id_kelas'       => $this->kelas->id_kelas,
            'id_siswa'       => $siswaBelum->id_siswa,
            'bergabung_pada' => now(),
        ]);

        $kuis = Kuis::create([
            'id_kelas'    => $this->kelas->id_kelas,
            'id_pengajar' => $pengajarModel->id_pengajar,
            'judul'       => 'Kuis Predikat & Belum',
            'status'      => 'aktif',
        ]);
        $soal = Soal::create([
            'id_mapel'   => $this->mapel->id_mapel,
            'tipe'       => 'isian',
            'pernyataan' => '5 + 5?',
            'versi'      => 1,
            'status'     => 'aktif',
        ]);
        $kuis->soal()->attach($soal->id_soal, ['bobot' => 100, 'urutan' => 1]);

        JawabanKuis::create([
            'id_kuis'          => $kuis->id_kuis,
            'id_siswa'         => $siswaSudah->id_siswa,
            'id_soal'          => $soal->id_soal,
            'pilihan_terpilih' => '10',
            'skor'             => 90,
            'penilaian'        => 'Benar (otomatis)',
        ]);

        $this->actingAs($this->pengajar)->get(route('kuis.hasil', $kuis))
            ->assertOk()
            ->assertSee('Sangat Baik')
            ->assertSee('Raka Belum Kuis')
            ->assertSee('Cetak Hasil');

        $csv = $this->actingAs($this->pengajar)->get(route('kuis.hasil.ekspor', $kuis));
        $csv->assertOk();
        $this->assertStringContainsString('Predikat', $csv->getContent());
        $this->assertStringContainsString('Sangat Baik', $csv->getContent());
    }

    public function test_melampirkan_soal_berstatus_arsip_ke_kuis_ditolak(): void
    {
        $pengajarModel = EvaluasiHelper::resolvePengajar($this->pengajar);
        $kuis = Kuis::create([
            'id_kelas'    => $this->kelas->id_kelas,
            'id_pengajar' => $pengajarModel->id_pengajar,
            'judul'       => 'Kuis Tolak Soal Arsip',
            'status'      => 'draf',
        ]);

        $soalArsip = Soal::create([
            'id_mapel'   => $this->mapel->id_mapel,
            'tipe'       => 'isian',
            'pernyataan' => 'Soal lama yang sudah diarsipkan',
            'versi'      => 1,
            'status'     => 'arsip',
        ]);

        $this->actingAs($this->pengajar)->post(route('kuis.soal.attach', $kuis), [
            'id_soal' => $soalArsip->id_soal,
            'bobot'   => 20,
        ])->assertSessionHasErrors('id_soal');

        $this->assertDatabaseMissing('kuis_soal', [
            'id_kuis' => $kuis->id_kuis,
            'id_soal' => $soalArsip->id_soal,
        ]);
    }
}
