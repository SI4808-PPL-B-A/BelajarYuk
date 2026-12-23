<?php

namespace Tests\Feature;

use App\Models\Bab;
use App\Models\Materi;
use App\Models\Topik;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Pbi07PembacaMateriTest extends TestCase
{
    use RefreshDatabase;

    private int $idMapelMatematika;
    private int $idMapelIpa;
    private Materi $materiPdfMtk;
    private Materi $materiPdfIpa;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->siapkanTabelPendukungBilaStandalone();

        $idJenjang = DB::table('jenjang_pendidikan')->insertGetId([
            'nama' => 'SMP Uji Konten',
            'deskripsi' => 'Jenjang pengujian PBI-07',
            'urutan' => 1,
        ]);

        $this->idMapelMatematika = DB::table('mata_pelajaran')->insertGetId([
            'kode' => 'MTK-UJI-07',
            'nama' => 'Matematika Uji',
            'id_jenjang' => $idJenjang,
        ]);

        $this->idMapelIpa = DB::table('mata_pelajaran')->insertGetId([
            'kode' => 'IPA-UJI-07',
            'nama' => 'IPA Uji',
            'id_jenjang' => $idJenjang,
        ]);

        $babMtk = Bab::create(['id_mapel' => $this->idMapelMatematika, 'judul' => 'Bab Aljabar', 'urutan' => 1]);
        $topikMtk = Topik::create(['id_bab' => $babMtk->id_bab, 'judul' => 'Operasi Aljabar', 'urutan' => 1]);
        Storage::disk('public')->put('materi/modul-mtk.pdf', '%PDF-1.4 dummy mtk');
        $this->materiPdfMtk = Materi::create([
            'id_topik' => $topikMtk->id_topik,
            'tipe' => 'pdf',
            'judul' => 'Modul Lengkap Aljabar',
            'path_berkas' => 'materi/modul-mtk.pdf',
            'unggah_pada' => now(),
        ]);

        $babIpa = Bab::create(['id_mapel' => $this->idMapelIpa, 'judul' => 'Bab Biologi', 'urutan' => 1]);
        $topikIpa = Topik::create(['id_bab' => $babIpa->id_bab, 'judul' => 'Struktur Sel', 'urutan' => 1]);
        Storage::disk('public')->put('materi/modul-ipa.pdf', '%PDF-1.4 dummy ipa');
        $this->materiPdfIpa = Materi::create([
            'id_topik' => $topikIpa->id_topik,
            'tipe' => 'pdf',
            'judul' => 'Modul Rahasia Biologi',
            'path_berkas' => 'materi/modul-ipa.pdf',
            'unggah_pada' => now(),
        ]);
    }

    public function test_siswa_hanya_dapat_membaca_materi_dan_berkas_pdf_dari_kelas_yang_diikutinya(): void
    {
        $siswaUser = $this->buatUserDenganPeran('siswa');
        $idSiswa = $this->pastikanRekamanSiswa($siswaUser);
        $idPengajar = $this->buatRekamanPengajarDummy();

        // Daftarkan siswa hanya pada kelas Matematika (bukan kelas IPA)
        $idKelasMtk = DB::table('kelas')->insertGetId([
            'nama' => '8A Matematika',
            'id_mapel' => $this->idMapelMatematika,
            'id_pengajar' => $idPengajar,
            'tahun_ajaran' => '2026/2027',
            'kuota' => 30,
            'status_aktif' => true,
        ]);

        DB::table('anggota_kelas')->insert([
            'id_kelas' => $idKelasMtk,
            'id_siswa' => $idSiswa,
        ]);

        // Daftar konten siswa hanya menampilkan materi Matematika, tidak menampilkan materi IPA
        $this->actingAs($siswaUser)
            ->get(route('siswa.konten.index'))
            ->assertOk()
            ->assertSee('Modul Lengkap Aljabar')
            ->assertDontSee('Modul Rahasia Biologi');

        // Membuka pembaca materi & stream berkas PDF Matematika -> diizinkan (200 OK)
        $this->actingAs($siswaUser)
            ->get(route('siswa.konten.materi.show', $this->materiPdfMtk))
            ->assertOk()
            ->assertSee('Modul Lengkap Aljabar');

        $respRaw = $this->actingAs($siswaUser)
            ->get(route('siswa.konten.materi.berkas', ['materi' => $this->materiPdfMtk, 'mode' => 'raw']));
        $respRaw->assertOk();
        $this->assertStringContainsString('application/octet-stream', (string) $respRaw->headers->get('Content-Type'));

        // Mencoba membuka pembaca materi atau mengunduh berkas PDF IPA (di luar kelas siswa) -> ditolak 403!
        $this->actingAs($siswaUser)
            ->get(route('siswa.konten.materi.show', $this->materiPdfIpa))
            ->assertForbidden();

        $this->actingAs($siswaUser)
            ->get(route('siswa.konten.materi.berkas', ['materi' => $this->materiPdfIpa]))
            ->assertForbidden();
    }

    public function test_pengajar_dan_admin_tetap_dapat_mengakses_seluruh_pembaca_materi(): void
    {
        $pengajar = $this->buatUserDenganPeran('pengajar');
        $admin = $this->buatUserDenganPeran('admin');

        $this->actingAs($pengajar)
            ->get(route('pengajar.konten.materi.show', $this->materiPdfIpa))
            ->assertOk()
            ->assertSee('Modul Rahasia Biologi');

        $this->actingAs($admin)
            ->get(route('admin.konten.materi.show', $this->materiPdfIpa))
            ->assertOk()
            ->assertSee('Modul Rahasia Biologi');
    }

    private function buatUserDenganPeran(string $peran): User
    {
        $atribut = Schema::hasColumn('users', 'role') ? ['role' => $peran] : [];

        return User::factory()->create($atribut);
    }

    private function pastikanRekamanSiswa(User $user): int
    {
        if (Schema::hasTable('pengguna') && ! DB::table('pengguna')->where('id_pengguna', $user->id)->exists()) {
            DB::table('pengguna')->insert([
                'id_pengguna' => $user->id,
                'nama' => $user->name,
                'email' => $user->email,
                'kata_sandi' => $user->password,
                'peran' => 'siswa',
            ]);
        }

        $existing = DB::table('siswa')->where('id_pengguna', $user->id)->value('id_siswa');
        if ($existing) {
            return (int) $existing;
        }

        return (int) DB::table('siswa')->insertGetId([
            'id_pengguna' => $user->id,
            'nis' => str_pad((string) (2026000000 + $user->id), 10, '0', STR_PAD_LEFT),
        ]);
    }

    private function buatRekamanPengajarDummy(): int
    {
        $guruUser = $this->buatUserDenganPeran('pengajar');

        if (Schema::hasTable('pengguna') && ! DB::table('pengguna')->where('id_pengguna', $guruUser->id)->exists()) {
            DB::table('pengguna')->insert([
                'id_pengguna' => $guruUser->id,
                'nama' => $guruUser->name,
                'email' => $guruUser->email,
                'kata_sandi' => $guruUser->password,
                'peran' => 'pengajar',
            ]);
        }

        $existing = DB::table('pengajar')->where('id_pengguna', $guruUser->id)->value('id_pengajar');
        if ($existing) {
            return (int) $existing;
        }

        return (int) DB::table('pengajar')->insertGetId([
            'id_pengguna' => $guruUser->id,
            'nidn' => str_pad((string) (102022000000 + $guruUser->id), 12, '0', STR_PAD_LEFT),
        ]);
    }

    private function siapkanTabelPendukungBilaStandalone(): void
    {
        if (! Schema::hasTable('pengguna')) {
            Schema::create('pengguna', function (Blueprint $table) {
                $table->bigIncrements('id_pengguna');
                $table->string('nama');
                $table->string('email')->unique();
                $table->string('kata_sandi');
                $table->string('peran');
            });
        }

        if (! Schema::hasTable('jenjang_pendidikan')) {
            Schema::create('jenjang_pendidikan', function (Blueprint $table) {
                $table->bigIncrements('id_jenjang');
                $table->string('nama')->unique();
                $table->text('deskripsi')->nullable();
                $table->integer('urutan')->default(1);
            });
        }

        if (! Schema::hasTable('mata_pelajaran')) {
            Schema::create('mata_pelajaran', function (Blueprint $table) {
                $table->bigIncrements('id_mapel');
                $table->string('kode')->unique();
                $table->string('nama');
                $table->unsignedBigInteger('id_jenjang');
            });
        }

        if (! Schema::hasTable('pengajar')) {
            Schema::create('pengajar', function (Blueprint $table) {
                $table->bigIncrements('id_pengajar');
                $table->unsignedBigInteger('id_pengguna');
                $table->string('nidn')->unique();
            });
        }

        if (! Schema::hasTable('siswa')) {
            Schema::create('siswa', function (Blueprint $table) {
                $table->bigIncrements('id_siswa');
                $table->unsignedBigInteger('id_pengguna');
                $table->string('nis')->unique();
            });
        }

        if (! Schema::hasTable('kelas')) {
            Schema::create('kelas', function (Blueprint $table) {
                $table->bigIncrements('id_kelas');
                $table->string('nama');
                $table->unsignedBigInteger('id_mapel');
                $table->unsignedBigInteger('id_pengajar');
                $table->string('tahun_ajaran');
                $table->integer('kuota')->default(30);
                $table->boolean('status_aktif')->default(true);
            });
        }

        if (! Schema::hasTable('anggota_kelas')) {
            Schema::create('anggota_kelas', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kelas');
                $table->unsignedBigInteger('id_siswa');
                $table->primary(['id_kelas', 'id_siswa']);
            });
        }
    }
}
