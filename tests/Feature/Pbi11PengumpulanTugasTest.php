<?php

namespace Tests\Feature;

use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Models\User;
use App\Support\EvaluasiHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Pbi11PengumpulanTugasTest extends TestCase
{
    use RefreshDatabase;

    private User $pengajar;
    private User $siswaA;
    private User $siswaB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengajar = User::factory()->create(['role' => 'pengajar', 'name' => 'Pak Bayu']);
        $this->siswaA = User::factory()->create(['role' => 'siswa', 'name' => 'Siswa A']);
        $this->siswaB = User::factory()->create(['role' => 'siswa', 'name' => 'Siswa B']);
    }

    public function test_siswa_dapat_mengumpulkan_berkas_tepat_waktu(): void
    {
        Storage::fake('public');

        $tugas = Tugas::create([
            'user_id'            => $this->pengajar->id,
            'judul'              => 'Tugas PDF Aljabar',
            'kelas'              => '8A',
            'batas_waktu'        => now()->addDays(2),
            'metode_pengumpulan' => 'berkas',
            'status'             => 'aktif',
        ]);

        $file = UploadedFile::fake()->create('jawaban.pdf', 120, 'application/pdf');

        $response = $this->actingAs($this->siswaA)->post(route('pengumpulan.store', $tugas), [
            'berkas'  => $file,
            'catatan' => 'Sudah selesai dikerjakan.',
            'aksi'    => 'kirim',
        ]);

        $response->assertRedirect(route('pengumpulan.index'));

        $kumpul = PengumpulanTugas::firstOrFail();
        $this->assertSame('tepat_waktu', $kumpul->status);
        $this->assertSame(1, $kumpul->versi);
        $this->assertNotNull($kumpul->path_berkas);
        Storage::disk('public')->assertExists($kumpul->path_berkas);
    }

    public function test_pengumpulan_melewati_tenggat_berstatus_terlambat_dan_mendukung_tautan_serta_ketikan(): void
    {
        $tugasTautan = Tugas::create([
            'user_id'            => $this->pengajar->id,
            'judul'              => 'Presentasi Video',
            'kelas'              => '10A',
            'batas_waktu'        => now()->subHours(3),
            'metode_pengumpulan' => 'tautan',
            'status'             => 'aktif',
        ]);

        $this->actingAs($this->siswaA)->post(route('pengumpulan.store', $tugasTautan), [
            'tautan' => 'https://drive.google.com/file/d/contoh/view',
            'aksi'   => 'kirim',
        ])->assertRedirect();

        $this->assertDatabaseHas('pengumpulan_tugas', [
            'id_tugas' => $tugasTautan->id_tugas,
            'status'   => 'terlambat',
            'tautan'   => 'https://drive.google.com/file/d/contoh/view',
        ]);

        $tugasKetik = Tugas::create([
            'user_id'            => $this->pengajar->id,
            'judul'              => 'Esai Singkat',
            'kelas'              => '10B',
            'batas_waktu'        => now()->addDay(),
            'metode_pengumpulan' => 'ketikan',
            'status'             => 'aktif',
        ]);

        $this->actingAs($this->siswaA)->post(route('pengumpulan.store', $tugasKetik), [
            'isi_teks' => 'Ini adalah jawaban ketikan langsung oleh siswa A.',
            'aksi'     => 'kirim',
        ])->assertRedirect();

        $this->assertDatabaseHas('pengumpulan_tugas', [
            'id_tugas' => $tugasKetik->id_tugas,
            'status'   => 'tepat_waktu',
            'isi_teks' => 'Ini adalah jawaban ketikan langsung oleh siswa A.',
        ]);
    }

    public function test_siswa_dapat_revisi_jawaban_dengan_versi_otomatis_naik(): void
    {
        $tugas = Tugas::create([
            'user_id'            => $this->pengajar->id,
            'judul'              => 'Tugas Revisi',
            'kelas'              => '9A',
            'batas_waktu'        => now()->addDays(3),
            'metode_pengumpulan' => 'ketikan',
            'status'             => 'aktif',
        ]);

        $this->actingAs($this->siswaA)->post(route('pengumpulan.store', $tugas), [
            'isi_teks' => 'Jawaban versi pertama',
            'aksi'     => 'kirim',
        ])->assertRedirect();

        $kumpul = PengumpulanTugas::firstOrFail();
        $this->assertSame(1, $kumpul->versi);

        $this->actingAs($this->siswaA)->put(route('pengumpulan.update', $kumpul), [
            'isi_teks' => 'Jawaban revisi lebih lengkap',
            'catatan'  => 'Perbaikan rumus nomor 2',
            'aksi'     => 'kirim',
        ])->assertRedirect();

        $kumpul->refresh();
        $this->assertSame(2, $kumpul->versi);
        $this->assertSame('Jawaban revisi lebih lengkap', $kumpul->isi_teks);
    }

    public function test_siswa_dapat_menarik_draf_namun_ditolak_menghapus_yang_sudah_final(): void
    {
        $tugas = Tugas::create([
            'user_id'            => $this->pengajar->id,
            'judul'              => 'Tugas Draf vs Final',
            'kelas'              => '7A',
            'batas_waktu'        => now()->addDays(2),
            'metode_pengumpulan' => 'ketikan',
            'status'             => 'aktif',
        ]);

        // Simpan sebagai draf
        $this->actingAs($this->siswaA)->post(route('pengumpulan.store', $tugas), [
            'isi_teks' => 'Masih draf sementara',
            'aksi'     => 'draf',
        ])->assertRedirect();

        $draf = PengumpulanTugas::firstOrFail();
        $this->assertSame('draf', $draf->status);

        // Tarik draf -> berhasil dihapus
        $this->actingAs($this->siswaA)->delete(route('pengumpulan.destroy', $draf))
            ->assertRedirect(route('pengumpulan.index'));
        $this->assertDatabaseMissing('pengumpulan_tugas', ['id_pengumpulan' => $draf->id_pengumpulan]);

        // Kirim final -> tidak boleh ditarik
        $this->actingAs($this->siswaA)->post(route('pengumpulan.store', $tugas), [
            'isi_teks' => 'Jawaban final',
            'aksi'     => 'kirim',
        ])->assertRedirect();

        $final = PengumpulanTugas::firstOrFail();
        $this->actingAs($this->siswaA)->delete(route('pengumpulan.destroy', $final))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('pengumpulan_tugas', ['id_pengumpulan' => $final->id_pengumpulan]);
    }

    public function test_isolasi_data_siswa_lain_dan_otorisasi_pengajar(): void
    {
        Storage::fake('public');

        $tugas = Tugas::create([
            'user_id'            => $this->pengajar->id,
            'judul'              => 'Tugas Isolasi',
            'kelas'              => '11A',
            'batas_waktu'        => now()->addDays(2),
            'metode_pengumpulan' => 'berkas',
            'status'             => 'aktif',
        ]);

        $siswaModelA = EvaluasiHelper::resolveSiswa($this->siswaA);
        $path = UploadedFile::fake()->create('rahasia.pdf', 50, 'application/pdf')->store('pengumpulan_tugas', 'public');

        $kumpulA = PengumpulanTugas::create([
            'id_tugas'    => $tugas->id_tugas,
            'id_siswa'    => $siswaModelA->id_siswa,
            'path_berkas' => $path,
            'versi'       => 1,
            'status'      => 'draf',
        ]);

        // Siswa B tidak boleh ubah, hapus, atau unduh milik Siswa A
        $this->actingAs($this->siswaB)->put(route('pengumpulan.update', $kumpulA), ['isi_teks' => 'hack'])
            ->assertStatus(403);
        $this->actingAs($this->siswaB)->delete(route('pengumpulan.destroy', $kumpulA))
            ->assertStatus(403);
        $this->actingAs($this->siswaB)->get(route('pengumpulan.download', $kumpulA))
            ->assertStatus(403);

        // Pengajar tidak boleh submit jawaban sebagai siswa
        $this->actingAs($this->pengajar)->post(route('pengumpulan.store', $tugas), ['isi_teks' => 'x'])
            ->assertStatus(403);

        // Pengajar dapat mengakses rekap & filter kelas serta mengunduh
        $this->actingAs($this->pengajar)->get(route('pengumpulan.index', ['kelas' => '11A']))
            ->assertOk()
            ->assertSee('Tugas Isolasi');
        $this->actingAs($this->pengajar)->get(route('tugas.pengumpulan.index', $tugas))
            ->assertOk()
            ->assertSee('Siswa A');
        $this->actingAs($this->pengajar)->get(route('pengumpulan.download', $kumpulA))
            ->assertOk();
    }

    public function test_pengajar_dapat_memberi_nilai_dan_revisi_siswa_terkunci_setelah_dinilai(): void
    {
        $tugas = Tugas::create([
            'user_id'            => $this->pengajar->id,
            'judul'              => 'Tugas Dinilai',
            'kelas'              => '12A',
            'batas_waktu'        => now()->addDays(2),
            'metode_pengumpulan' => 'ketikan',
            'status'             => 'aktif',
        ]);

        $this->actingAs($this->siswaA)->post(route('pengumpulan.store', $tugas), [
            'isi_teks' => 'Jawaban siap dinilai',
            'aksi'     => 'kirim',
        ])->assertRedirect();

        $kumpul = PengumpulanTugas::firstOrFail();

        // Siswa tidak boleh memberi nilai
        $this->actingAs($this->siswaA)->patch(route('pengumpulan.nilai', $kumpul), ['nilai' => 100])
            ->assertStatus(403);

        // Pengajar memberi nilai
        $this->actingAs($this->pengajar)->patch(route('pengumpulan.nilai', $kumpul), [
            'nilai'   => 92,
            'catatan' => 'Analisis sangat rapi.',
        ])->assertRedirect();

        $kumpul->refresh();
        $this->assertSame(92, $kumpul->nilai);
        $this->assertSame('Analisis sangat rapi.', $kumpul->catatan);

        // Setelah dinilai, siswa tidak bisa revisi lagi
        $this->actingAs($this->siswaA)->put(route('pengumpulan.update', $kumpul), [
            'isi_teks' => 'Coba ubah setelah dinilai',
            'aksi'     => 'kirim',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame('Jawaban siap dinilai', $kumpul->fresh()->isi_teks);
    }

    public function test_pengajar_dapat_mengekspor_rekap_pengumpulan_csv_dan_siswa_ditolak(): void
    {
        $tugas = Tugas::create([
            'user_id'            => $this->pengajar->id,
            'judul'              => 'Tugas Ekspor CSV',
            'kelas'              => '9B',
            'batas_waktu'        => now()->addDays(2),
            'metode_pengumpulan' => 'ketikan',
            'status'             => 'aktif',
        ]);

        $this->actingAs($this->siswaA)->post(route('pengumpulan.store', $tugas), [
            'isi_teks' => 'Isi jawaban ekspor',
            'aksi'     => 'kirim',
        ])->assertRedirect();

        $this->actingAs($this->siswaA)->get(route('tugas.pengumpulan.ekspor', $tugas))
            ->assertStatus(403);

        $res = $this->actingAs($this->pengajar)->get(route('tugas.pengumpulan.ekspor', $tugas));
        $res->assertOk();
        $this->assertStringContainsString('text/csv', (string) $res->headers->get('Content-Type'));
        $this->assertStringContainsString('Siswa A', $res->getContent());
    }

    public function test_draf_kosong_dan_tautan_tidak_valid_ditolak(): void
    {
        $tugasTautan = Tugas::create([
            'user_id'            => $this->pengajar->id,
            'judul'              => 'Tugas Tautan Validasi',
            'kelas'              => '10C',
            'batas_waktu'        => now()->addDays(2),
            'metode_pengumpulan' => 'tautan',
            'status'             => 'aktif',
        ]);

        // Draf kosong ditolak
        $this->actingAs($this->siswaA)->post(route('pengumpulan.store', $tugasTautan), [
            'aksi' => 'draf',
        ])->assertSessionHasErrors('catatan');

        // Tautan bukan URL valid ditolak
        $this->actingAs($this->siswaA)->post(route('pengumpulan.store', $tugasTautan), [
            'tautan' => 'bukan-url-valid',
            'aksi'   => 'kirim',
        ])->assertSessionHasErrors('tautan');
    }

    public function test_pengumpulan_pada_tugas_ditutup_ditolak_dan_aksi_valid_mencatat_audit(): void
    {
        $tugasTutup = Tugas::create([
            'user_id'            => $this->pengajar->id,
            'judul'              => 'Tugas Ditutup',
            'kelas'              => '8D',
            'batas_waktu'        => now()->addDays(2),
            'metode_pengumpulan' => 'ketikan',
            'status'             => 'ditutup',
        ]);

        $this->actingAs($this->siswaA)->post(route('pengumpulan.store', $tugasTutup), [
            'isi_teks' => 'Coba kumpul saat ditutup',
            'aksi'     => 'kirim',
        ])->assertRedirect()->assertSessionHas('error');

        $tugasAktif = Tugas::create([
            'user_id'            => $this->pengajar->id,
            'judul'              => 'Tugas Audit Kumpul',
            'kelas'              => '8D',
            'batas_waktu'        => now()->addDays(2),
            'metode_pengumpulan' => 'ketikan',
            'status'             => 'aktif',
        ]);

        $this->actingAs($this->siswaA)->post(route('pengumpulan.store', $tugasAktif), [
            'isi_teks' => 'Jawaban valid tercatat audit',
            'aksi'     => 'kirim',
        ])->assertRedirect();

        $this->assertDatabaseHas('log_audit', [
            'id_pengguna'     => $this->siswaA->id,
            'aksi'            => 'buat',
            'tabel_terdampak' => 'pengumpulan_tugas',
        ]);
    }

    public function test_siswa_dapat_memfilter_pengumpulan_berdasarkan_status_dan_kelas(): void
    {
        $tugas8A = Tugas::create([
            'user_id'            => $this->pengajar->id,
            'judul'              => 'Tugas Filter 8A',
            'kelas'              => '8A',
            'batas_waktu'        => now()->addDays(2),
            'metode_pengumpulan' => 'ketikan',
            'status'             => 'aktif',
        ]);

        $tugas9B = Tugas::create([
            'user_id'            => $this->pengajar->id,
            'judul'              => 'Tugas Filter 9B',
            'kelas'              => '9B',
            'batas_waktu'        => now()->addDays(2),
            'metode_pengumpulan' => 'ketikan',
            'status'             => 'aktif',
        ]);

        $this->actingAs($this->siswaA)->post(route('pengumpulan.store', $tugas8A), [
            'isi_teks' => 'Sudah dikirim tepat waktu',
            'aksi'     => 'kirim',
        ])->assertRedirect();

        $this->actingAs($this->siswaA)->get(route('pengumpulan.index', ['status' => 'tepat_waktu']))
            ->assertOk()
            ->assertSee('Tugas Filter 8A')
            ->assertDontSee('Tugas Filter 9B');

        $this->actingAs($this->siswaA)->get(route('pengumpulan.index', ['status' => 'belum', 'kelas' => '9B']))
            ->assertOk()
            ->assertSee('Tugas Filter 9B')
            ->assertDontSee('Tugas Filter 8A');
    }

    public function test_pengajar_lain_ditolak_mengakses_menilai_mengunduh_dan_mengekspor_pengumpulan_bukan_miliknya(): void
    {
        Storage::fake('public');

        $pengajarLain = User::factory()->create(['role' => 'pengajar', 'name' => 'Pengajar Lain']);
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Evaluasi']);

        $tugas = Tugas::create([
            'user_id'            => $this->pengajar->id,
            'judul'              => 'Tugas Khusus Pak Bayu',
            'kelas'              => '11B',
            'batas_waktu'        => now()->addDays(2),
            'metode_pengumpulan' => 'berkas',
            'status'             => 'aktif',
        ]);

        $siswaModelA = EvaluasiHelper::resolveSiswa($this->siswaA);
        $path = UploadedFile::fake()->create('jawaban-privat.pdf', 50, 'application/pdf')->store('pengumpulan_tugas', 'public');

        $kumpul = PengumpulanTugas::create([
            'id_tugas'    => $tugas->id_tugas,
            'id_siswa'    => $siswaModelA->id_siswa,
            'path_berkas' => $path,
            'versi'       => 1,
            'status'      => 'tepat_waktu',
        ]);

        $this->actingAs($pengajarLain)->get(route('pengumpulan.index'))
            ->assertOk()
            ->assertDontSee('Tugas Khusus Pak Bayu');
        $this->actingAs($pengajarLain)->get(route('tugas.pengumpulan.index', $tugas))
            ->assertStatus(403);
        $this->actingAs($pengajarLain)->patch(route('pengumpulan.nilai', $kumpul), ['nilai' => 80])
            ->assertStatus(403);
        $this->actingAs($pengajarLain)->get(route('tugas.pengumpulan.ekspor', $tugas))
            ->assertStatus(403);
        $this->actingAs($pengajarLain)->get(route('pengumpulan.download', $kumpul))
            ->assertStatus(403);

        $this->actingAs($admin)->get(route('tugas.pengumpulan.index', $tugas))
            ->assertOk();
        $this->actingAs($admin)->get(route('tugas.pengumpulan.ekspor', $tugas))
            ->assertOk();
        $this->actingAs($admin)->get(route('pengumpulan.download', $kumpul))
            ->assertOk();
    }
}
