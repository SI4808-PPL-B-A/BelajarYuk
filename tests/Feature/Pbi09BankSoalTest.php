<?php

namespace Tests\Feature;

use App\Models\Bab;
use App\Models\BankSoal;
use App\Models\KunciJawaban;
use App\Models\Soal;
use App\Models\Topik;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Pbi09BankSoalTest extends TestCase
{
    use RefreshDatabase;

    private User $pengajar;
    private int $idMapelMatematika;
    private int $idMapelIpa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanTabelPendukungBilaStandalone();

        $atributUser = Schema::hasColumn('users', 'role')
            ? ['role' => 'pengajar']
            : [];
        $this->pengajar = User::factory()->create($atributUser);

        $idJenjang = DB::table('jenjang_pendidikan')->insertGetId([
            'nama' => 'SMP Uji',
            'deskripsi' => 'Jenjang pengujian PBI-09',
            'urutan' => 1,
        ]);

        $this->idMapelMatematika = DB::table('mata_pelajaran')->insertGetId([
            'kode' => 'MTK-UJI-09',
            'nama' => 'Matematika Uji',
            'id_jenjang' => $idJenjang,
        ]);

        $this->idMapelIpa = DB::table('mata_pelajaran')->insertGetId([
            'kode' => 'IPA-UJI-09',
            'nama' => 'IPA Uji',
            'id_jenjang' => $idJenjang,
        ]);
    }

    public function test_pengajar_dapat_membuat_mengubah_dan_menghapus_bank_soal(): void
    {
        $this->actingAs($this->pengajar)
            ->post(route('pengajar.soal.bank.store'), [
                'nama' => 'Bank Soal Aljabar',
                'id_mapel' => $this->idMapelMatematika,
                'tingkat_kesulitan' => 'mudah',
                'jenjang' => 'SMP',
                'deskripsi' => 'Latihan dasar aljabar',
            ])
            ->assertRedirect(route('pengajar.soal.index'))
            ->assertSessionHasNoErrors();

        $bank = BankSoal::firstOrFail();
        $this->assertSame('Bank Soal Aljabar', $bank->nama);

        $this->actingAs($this->pengajar)
            ->put(route('pengajar.soal.bank.update', $bank), [
                'nama' => 'Bank Soal Aljabar Lanjutan',
                'id_mapel' => $this->idMapelMatematika,
                'tingkat_kesulitan' => 'sulit',
                'jenjang' => 'SMP',
                'deskripsi' => 'Latihan tingkat lanjut',
            ])
            ->assertRedirect(route('pengajar.soal.index'))
            ->assertSessionHasNoErrors();

        $bank->refresh();
        $this->assertSame('sulit', $bank->tingkat_kesulitan);

        $this->actingAs($this->pengajar)
            ->delete(route('pengajar.soal.bank.destroy', $bank))
            ->assertRedirect(route('pengajar.soal.index'));

        $this->assertDatabaseMissing('bank_soal', ['id_bank_soal' => $bank->id_bank_soal]);
    }

    public function test_pengajar_dapat_menambahkan_empat_tipe_soal_beserta_kunci_dan_bobot(): void
    {
        $bank = $this->buatBankSoal($this->idMapelMatematika);

        // 1. Pilihan Ganda
        $this->actingAs($this->pengajar)
            ->post(route('pengajar.soal.store', $bank), [
                'tipe' => 'pilihan_ganda',
                'pernyataan' => 'Nilai x dari 2x = 10 adalah...',
                'opsi_a' => '3',
                'opsi_b' => '4',
                'opsi_c' => '5',
                'opsi_d' => '6',
                'jawaban_benar' => 'C',
                'bobot' => 25,
                'pembahasan' => '10 dibagi 2 sama dengan 5.',
            ])
            ->assertRedirect(route('pengajar.soal.bank.show', $bank))
            ->assertSessionHasNoErrors();

        // 2. Benar / Salah
        $this->actingAs($this->pengajar)
            ->post(route('pengajar.soal.store', $bank), [
                'tipe' => 'benar_salah',
                'pernyataan' => 'Bilangan prima terkecil adalah 2.',
                'jawaban_benar' => 'Benar',
                'bobot' => 25,
            ])
            ->assertRedirect(route('pengajar.soal.bank.show', $bank))
            ->assertSessionHasNoErrors();

        // 3. Isian Singkat
        $this->actingAs($this->pengajar)
            ->post(route('pengajar.soal.store', $bank), [
                'tipe' => 'isian',
                'pernyataan' => 'Hasil dari 7 x 8 adalah...',
                'jawaban_benar' => '56',
                'bobot' => 25,
            ])
            ->assertRedirect(route('pengajar.soal.bank.show', $bank))
            ->assertSessionHasNoErrors();

        // 4. Esai (uraian)
        $this->actingAs($this->pengajar)
            ->post(route('pengajar.soal.store', $bank), [
                'tipe' => 'uraian',
                'pernyataan' => 'Jelaskan sifat komutatif penjumlahan!',
                'pembahasan' => 'Urutan penjumlahan dua bilangan tidak mengubah hasil (a + b = b + a).',
                'bobot' => 25,
            ])
            ->assertRedirect(route('pengajar.soal.bank.show', $bank))
            ->assertSessionHasNoErrors();

        $this->assertSame(4, Soal::where('id_bank_soal', $bank->id_bank_soal)->count());
        $this->assertSame(4, KunciJawaban::count());

        $this->actingAs($this->pengajar)
            ->get(route('pengajar.soal.bank.show', $bank))
            ->assertOk()
            ->assertSee('Total Bobot Aktif: 100');
    }

    public function test_tambah_dan_ubah_soal_menolak_topik_dari_mata_pelajaran_lain(): void
    {
        $bankMtk = $this->buatBankSoal($this->idMapelMatematika);

        $babMtk = Bab::create(['id_mapel' => $this->idMapelMatematika, 'judul' => 'Bab Aljabar', 'urutan' => 1]);
        $topikMtk = Topik::create(['id_bab' => $babMtk->id_bab, 'judul' => 'Persamaan Linear', 'urutan' => 1]);

        $babIpa = Bab::create(['id_mapel' => $this->idMapelIpa, 'judul' => 'Bab Sel', 'urutan' => 1]);
        $topikIpa = Topik::create(['id_bab' => $babIpa->id_bab, 'judul' => 'Organel Sel', 'urutan' => 1]);

        // Tambah soal ke Bank Matematika dengan topik IPA -> harus ditolak
        $this->actingAs($this->pengajar)
            ->post(route('pengajar.soal.store', $bankMtk), [
                'tipe' => 'isian',
                'id_topik' => $topikIpa->id_topik,
                'pernyataan' => 'Soal dengan topik salah mapel',
                'jawaban_benar' => 'x = 2',
                'bobot' => 10,
            ])
            ->assertSessionHasErrors('id_topik');

        $this->assertSame(0, Soal::where('id_bank_soal', $bankMtk->id_bank_soal)->count());

        // Tambah soal ke Bank Matematika dengan topik Matematika -> harus diterima
        $this->actingAs($this->pengajar)
            ->post(route('pengajar.soal.store', $bankMtk), [
                'tipe' => 'isian',
                'id_topik' => $topikMtk->id_topik,
                'pernyataan' => 'Soal dengan topik sesuai mapel',
                'jawaban_benar' => 'x = 2',
                'bobot' => 10,
            ])
            ->assertSessionHasNoErrors();

        $soal = Soal::where('id_bank_soal', $bankMtk->id_bank_soal)->firstOrFail();
        $this->assertSame($topikMtk->id_topik, (int) $soal->id_topik);

        // Ubah soal dengan topik lintas mapel (IPA) -> harus ditolak dan topik tetap topik Matematika
        $this->actingAs($this->pengajar)
            ->put(route('pengajar.soal.update', [$bankMtk, $soal]), [
                'tipe' => 'isian',
                'id_topik' => $topikIpa->id_topik,
                'pernyataan' => 'Coba ubah ke topik IPA',
                'jawaban_benar' => 'x = 2',
                'bobot' => 10,
            ])
            ->assertSessionHasErrors('id_topik');

        $soal->refresh();
        $this->assertSame($topikMtk->id_topik, (int) $soal->id_topik);
    }

    public function test_mengganti_mata_pelajaran_bank_soal_mengosongkan_topik_mata_pelajaran_lama(): void
    {
        $bank = $this->buatBankSoal($this->idMapelMatematika);

        $babMtk = Bab::create(['id_mapel' => $this->idMapelMatematika, 'judul' => 'Bab Himpunan', 'urutan' => 1]);
        $topikMtk = Topik::create(['id_bab' => $babMtk->id_bab, 'judul' => 'Irisan Himpunan', 'urutan' => 1]);

        $this->actingAs($this->pengajar)
            ->post(route('pengajar.soal.store', $bank), [
                'tipe' => 'isian',
                'id_topik' => $topikMtk->id_topik,
                'pernyataan' => 'Irisan {1,2} dan {2,3} adalah...',
                'jawaban_benar' => '{2}',
                'bobot' => 15,
            ])
            ->assertSessionHasNoErrors();

        $soal = Soal::where('id_bank_soal', $bank->id_bank_soal)->firstOrFail();
        $this->assertSame($topikMtk->id_topik, (int) $soal->id_topik);

        // Ubah mata pelajaran Bank Soal dari Matematika ke IPA
        $this->actingAs($this->pengajar)
            ->put(route('pengajar.soal.bank.update', $bank), [
                'nama' => 'Bank Soal IPA Terpadu',
                'id_mapel' => $this->idMapelIpa,
                'tingkat_kesulitan' => 'menengah',
                'jenjang' => 'SMP',
                'deskripsi' => 'Dipindahkan ke mapel IPA',
            ])
            ->assertRedirect(route('pengajar.soal.index'))
            ->assertSessionHasNoErrors();

        $soal->refresh();
        $this->assertSame($this->idMapelIpa, (int) $soal->id_mapel);
        $this->assertNull($soal->id_topik);
    }

    public function test_mengganti_mata_pelajaran_bank_soal_ditolak_bila_soal_dipakai_kuis_dan_mendukung_patch(): void
    {
        $bank = $this->buatBankSoal($this->idMapelMatematika);

        $babMtk = Bab::create(['id_mapel' => $this->idMapelMatematika, 'judul' => 'Bab Geometri', 'urutan' => 1]);
        $topikMtk = Topik::create(['id_bab' => $babMtk->id_bab, 'judul' => 'Segitiga', 'urutan' => 1]);

        $this->actingAs($this->pengajar)
            ->post(route('pengajar.soal.store', $bank), [
                'tipe' => 'isian',
                'id_topik' => $topikMtk->id_topik,
                'pernyataan' => 'Jumlah sudut segitiga adalah...',
                'jawaban_benar' => '180',
                'bobot' => 10,
            ])
            ->assertSessionHasNoErrors();

        $soal = Soal::where('id_bank_soal', $bank->id_bank_soal)->firstOrFail();
        $this->tautkanSoalKeKuis($soal->id_soal, $this->idMapelMatematika);

        // Mencoba mengganti id_mapel via PATCH ketika soal sudah tertaut kuis -> ditolak
        $this->actingAs($this->pengajar)
            ->patch(route('pengajar.soal.bank.update', $bank), [
                'nama' => 'Coba Ganti Mapel',
                'id_mapel' => $this->idMapelIpa,
                'tingkat_kesulitan' => 'mudah',
                'jenjang' => 'SMP',
                'deskripsi' => 'Tidak boleh pindah mapel',
            ])
            ->assertSessionHasErrors('id_mapel');

        $bank->refresh();
        $soal->refresh();
        $this->assertSame($this->idMapelMatematika, (int) $bank->id_mapel);
        $this->assertSame($this->idMapelMatematika, (int) $soal->id_mapel);
        $this->assertSame($topikMtk->id_topik, (int) $soal->id_topik);

        // Mengubah nama/deskripsi via PATCH tanpa mengganti id_mapel -> tetap diizinkan
        $this->actingAs($this->pengajar)
            ->patch(route('pengajar.soal.bank.update', $bank), [
                'nama' => 'Bank Geometri Diperbarui',
                'id_mapel' => $this->idMapelMatematika,
                'tingkat_kesulitan' => 'menengah',
                'jenjang' => 'SMP',
                'deskripsi' => 'Nama diperbarui tanpa ganti mapel',
            ])
            ->assertSessionHasNoErrors();

        $bank->refresh();
        $this->assertSame('Bank Geometri Diperbarui', $bank->nama);
    }

    public function test_mengubah_soal_yang_sudah_dipakai_kuis_membuat_versi_baru_dan_mengarsipkan_versi_lama(): void
    {
        $bank = $this->buatBankSoal($this->idMapelMatematika);

        $this->actingAs($this->pengajar)
            ->post(route('pengajar.soal.store', $bank), [
                'tipe' => 'pilihan_ganda',
                'pernyataan' => 'Hasil 3 + 4 adalah...',
                'opsi_a' => '5',
                'opsi_b' => '6',
                'opsi_c' => '7',
                'opsi_d' => '8',
                'jawaban_benar' => 'C',
                'bobot' => 10,
            ])
            ->assertSessionHasNoErrors();

        $soalAwal = Soal::where('id_bank_soal', $bank->id_bank_soal)->firstOrFail();
        $this->assertSame(1, (int) $soalAwal->versi);

        // Sebelum dipakai kuis: update memperbarui rekaman langsung tanpa menambah versi
        $this->actingAs($this->pengajar)
            ->put(route('pengajar.soal.update', [$bank, $soalAwal]), [
                'tipe' => 'pilihan_ganda',
                'pernyataan' => 'Hasil 3 + 5 adalah...',
                'opsi_a' => '5',
                'opsi_b' => '6',
                'opsi_c' => '7',
                'opsi_d' => '8',
                'jawaban_benar' => 'D',
                'bobot' => 15,
            ])
            ->assertSessionHasNoErrors();

        $soalAwal->refresh();
        $this->assertSame(1, (int) $soalAwal->versi);
        $this->assertSame('D', $soalAwal->kunci()->first()->jawaban_benar);

        // Tautkan soal ke kuis_soal, lalu ubah lagi -> harus membuat versi 2 & mengarsipkan versi 1
        $this->tautkanSoalKeKuis($soalAwal->id_soal, $this->idMapelMatematika);

        $this->actingAs($this->pengajar)
            ->put(route('pengajar.soal.update', [$bank, $soalAwal]), [
                'tipe' => 'pilihan_ganda',
                'pernyataan' => 'Hasil 3 + 3 adalah...',
                'opsi_a' => '5',
                'opsi_b' => '6',
                'opsi_c' => '7',
                'opsi_d' => '8',
                'jawaban_benar' => 'B',
                'bobot' => 20,
            ])
            ->assertRedirect(route('pengajar.soal.bank.show', $bank))
            ->assertSessionHasNoErrors();

        $soalAwal->refresh();
        $this->assertSame('arsip', $soalAwal->status);
        $this->assertSame('D', $soalAwal->kunci()->first()->jawaban_benar);

        $soalVersiBaru = Soal::where('id_bank_soal', $bank->id_bank_soal)
            ->where('status', 'aktif')
            ->firstOrFail();

        $this->assertNotSame($soalAwal->id_soal, $soalVersiBaru->id_soal);
        $this->assertSame(2, (int) $soalVersiBaru->versi);
        $this->assertSame('B', $soalVersiBaru->kunci()->first()->jawaban_benar);

        // Soal berstatus arsip ditolak bila diubah kembali
        $this->actingAs($this->pengajar)
            ->put(route('pengajar.soal.update', [$bank, $soalAwal]), [
                'tipe' => 'isian',
                'pernyataan' => 'Coba ubah arsip',
                'jawaban_benar' => '1',
                'bobot' => 10,
            ])
            ->assertSessionHasErrors('soal');
    }

    public function test_menghapus_soal_yang_dipakai_kuis_mengarsipkan_soal_dan_melindungi_bank_soal(): void
    {
        $bank = $this->buatBankSoal($this->idMapelMatematika);

        $this->actingAs($this->pengajar)->post(route('pengajar.soal.store', $bank), [
            'tipe' => 'isian',
            'pernyataan' => 'Soal belum dipakai kuis',
            'jawaban_benar' => 'A',
            'bobot' => 10,
        ]);

        $this->actingAs($this->pengajar)->post(route('pengajar.soal.store', $bank), [
            'tipe' => 'isian',
            'pernyataan' => 'Soal sudah dipakai kuis',
            'jawaban_benar' => 'B',
            'bobot' => 10,
        ]);

        [$soalBebas, $soalTerpakai] = Soal::where('id_bank_soal', $bank->id_bank_soal)
            ->orderBy('id_soal')
            ->get();

        $this->tautkanSoalKeKuis($soalTerpakai->id_soal, $this->idMapelMatematika);

        // Hapus soal yang belum dipakai kuis -> terhapus permanen
        $this->actingAs($this->pengajar)
            ->delete(route('pengajar.soal.destroy', [$bank, $soalBebas]))
            ->assertRedirect(route('pengajar.soal.bank.show', $bank));
        $this->assertDatabaseMissing('soal', ['id_soal' => $soalBebas->id_soal]);

        // Hapus soal yang sudah dipakai kuis -> berubah menjadi arsip (tidak hilang)
        $this->actingAs($this->pengajar)
            ->delete(route('pengajar.soal.destroy', [$bank, $soalTerpakai]))
            ->assertRedirect(route('pengajar.soal.bank.show', $bank));
        $this->assertDatabaseHas('soal', [
            'id_soal' => $soalTerpakai->id_soal,
            'status' => 'arsip',
        ]);

        // Hapus Bank Soal yang memiliki soal terpakai di kuis -> ditolak
        $this->actingAs($this->pengajar)
            ->delete(route('pengajar.soal.bank.destroy', $bank))
            ->assertSessionHasErrors('bank_soal');
        $this->assertDatabaseHas('bank_soal', ['id_bank_soal' => $bank->id_bank_soal]);
    }

    public function test_halaman_cetak_lembar_soal_tidak_membocorkan_kunci_jawaban_maupun_soal_arsip(): void
    {
        $bank = $this->buatBankSoal($this->idMapelMatematika);

        $this->actingAs($this->pengajar)->post(route('pengajar.soal.store', $bank), [
            'tipe' => 'isian',
            'pernyataan' => 'Pertanyaan ujian tulis aktif',
            'jawaban_benar' => 'KUNCI_RAHASIA_UJIAN',
            'pembahasan' => 'PEMBAHASAN_RAHASIA_UJIAN',
            'bobot' => 20,
        ]);

        $arsip = new Soal();
        $arsip->id_bank_soal = $bank->id_bank_soal;
        $arsip->id_mapel = $this->idMapelMatematika;
        $arsip->tipe = 'isian';
        $arsip->pernyataan = 'PERTANYAAN_ARSIP_LAMA';
        $arsip->bobot = 10;
        $arsip->versi = 1;
        $arsip->status = 'arsip';
        $arsip->save();

        $this->actingAs($this->pengajar)
            ->get(route('pengajar.soal.bank.cetak', $bank))
            ->assertOk()
            ->assertSee('Pertanyaan ujian tulis aktif')
            ->assertDontSee('KUNCI_RAHASIA_UJIAN')
            ->assertDontSee('PEMBAHASAN_RAHASIA_UJIAN')
            ->assertDontSee('PERTANYAAN_ARSIP_LAMA');
    }

    private function buatBankSoal(int $idMapel): BankSoal
    {
        return BankSoal::create([
            'nama' => 'Bank Soal Pengujian',
            'id_mapel' => $idMapel,
            'jenjang' => 'SMP',
            'tingkat_kesulitan' => 'mudah',
            'deskripsi' => 'Bank soal otomatis untuk PHPUnit',
        ]);
    }

    private function tautkanSoalKeKuis(int $idSoal, int $idMapel): void
    {
        $idKuis = 1;

        if (Schema::hasTable('kuis') && Schema::hasTable('kelas') && Schema::hasTable('pengajar')) {
            $idPengajar = DB::table('pengajar')->value('id_pengajar');
            $idKelas = DB::table('kelas')->insertGetId([
                'nama' => '8A Uji',
                'id_mapel' => $idMapel,
                'id_pengajar' => $idPengajar,
                'tahun_ajaran' => '2026/2027',
                'kuota' => 30,
                'status_aktif' => true,
            ]);
            $idKuis = DB::table('kuis')->insertGetId([
                'id_kelas' => $idKelas,
                'id_pengajar' => $idPengajar,
                'judul' => 'Kuis Harian Uji',
                'status' => 'aktif',
            ]);
        }

        DB::table('kuis_soal')->insert([
            'id_kuis' => $idKuis,
            'id_soal' => $idSoal,
            'bobot' => 10,
            'urutan' => 1,
        ]);
    }

    private function siapkanTabelPendukungBilaStandalone(): void
    {
        if (!Schema::hasTable('jenjang_pendidikan')) {
            Schema::create('jenjang_pendidikan', function (Blueprint $table) {
                $table->bigIncrements('id_jenjang');
                $table->string('nama')->unique();
                $table->text('deskripsi')->nullable();
                $table->integer('urutan')->default(1);
            });
        }

        if (!Schema::hasTable('mata_pelajaran')) {
            Schema::create('mata_pelajaran', function (Blueprint $table) {
                $table->bigIncrements('id_mapel');
                $table->string('kode')->unique();
                $table->string('nama');
                $table->unsignedBigInteger('id_jenjang');
            });
        }

        if (!Schema::hasTable('kuis_soal')) {
            Schema::create('kuis_soal', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kuis');
                $table->unsignedBigInteger('id_soal');
                $table->integer('bobot')->default(1);
                $table->integer('urutan')->default(1);
                $table->primary(['id_kuis', 'id_soal']);
            });
        }
    }
}
