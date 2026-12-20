<?php

namespace Tests\Feature;

use App\Models\Grade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class GradeTest extends TestCase
{
    use RefreshDatabase;

    protected User $pengajar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengajar = User::factory()->create(['role' => 'pengajar']);
        $this->actingAs($this->pengajar);
    }

    public function test_pengajar_dapat_melihat_daftar_nilai(): void
    {
        $siswa = $this->buatSiswa();
        $this->buatNilai($siswa);

        $this->get('/nilai')
            ->assertOk()
            ->assertSee('PBI-13 · Nilai Siswa')
            ->assertSee($siswa->name)
            ->assertSee('Latihan Matematika');
    }

    public function test_rekapitulasi_menampilkan_jumlah_dan_rata_rata_nilai_per_siswa(): void
    {
        $siswaDenganNilai = $this->buatSiswa();
        $siswaTanpaNilai = User::factory()->create([
            'name' => 'Siswa Tanpa Nilai',
            'role' => 'siswa',
        ]);
        $this->buatNilai($siswaDenganNilai);
        Grade::create([
            'user_id' => $siswaDenganNilai->id,
            'activity' => 'Kuis',
            'score' => 90,
            'reason' => 'Penilaian kuis.',
        ]);

        $this->get('/nilai')
            ->assertOk()
            ->assertSee('Rekapitulasi Nilai')
            ->assertSee($siswaDenganNilai->name)
            ->assertSee('2')
            ->assertSee('86,00')
            ->assertSee('Siswa Tanpa Nilai')
            ->assertSee('0');
    }

    public function test_filter_nilai_dan_rekapitulasi_mengikuti_siswa_aktivitas_dan_rentang_skor(): void
    {
        $siswaA = $this->buatSiswa();
        $siswaB = User::factory()->create(['name' => 'Siswa Filter B', 'role' => 'siswa']);
        $this->buatNilai($siswaA);
        Grade::create([
            'user_id' => $siswaA->id,
            'activity' => 'Kuis Lanjutan',
            'score' => 91,
            'reason' => 'Nilai kuis lanjutan.',
        ]);
        Grade::create([
            'user_id' => $siswaB->id,
            'activity' => 'Latihan Matematika',
            'score' => 95,
            'reason' => 'Nilai siswa lain.',
        ]);

        $this->get(route('grades.index', [
            'user_id' => $siswaA->id,
            'search' => 'Lanjutan',
            'score_min' => 90,
            'score_max' => 95,
        ]))
            ->assertOk()
            ->assertViewHas('grades', fn ($grades) => $grades->total() === 1)
            ->assertViewHas('recapitulasi', fn ($recap) => $recap->count() === 1
                && (int) $recap->first()->id === $siswaA->id
                && (int) $recap->first()->total_nilai === 1
                && (float) $recap->first()->rata_rata === 91.0);
    }

    public function test_daftar_nilai_dipaginasi_dan_mempertahankan_filter(): void
    {
        $siswa = $this->buatSiswa();
        foreach (range(1, 26) as $urutan) {
            Grade::create([
                'user_id' => $siswa->id,
                'activity' => "Kuis {$urutan}",
                'score' => 80,
                'reason' => 'Nilai kuis.',
            ]);
        }

        $this->get(route('grades.index', ['search' => 'Kuis', 'score_min' => 75]))
            ->assertOk()
            ->assertViewHas('grades', fn ($grades) => $grades->total() === 26
                && $grades->count() === 25
                && $grades->hasMorePages())
            ->assertSee('search=Kuis');
    }

    public function test_ekspor_csv_mengikuti_filter_dan_mencegah_formula_spreadsheet(): void
    {
        $siswa = $this->buatSiswa();
        Grade::create([
            'user_id' => $siswa->id,
            'activity' => '=HYPERLINK("https://example.test")',
            'score' => 80,
            'reason' => 'Nilai untuk ekspor.',
        ]);
        Grade::create([
            'user_id' => $this->buatSiswa()->id,
            'activity' => 'Aktivitas tidak dipilih',
            'score' => 90,
            'reason' => 'Tidak boleh ikut ekspor.',
        ]);

        $response = $this->get(route('grades.export', ['user_id' => $siswa->id]))
            ->assertOk()
            ->assertDownload('laporan-nilai.csv');
        $csv = $response->streamedContent();

        $this->assertStringContainsString('Siswa;Aktivitas;Nilai', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('Aktivitas tidak dipilih', $csv);
    }

    public function test_ekspor_riwayat_mengikuti_filter_siswa(): void
    {
        $siswaTerpilih = $this->buatSiswa();
        $siswaLain = $this->buatSiswa();
        foreach ([
            [$siswaTerpilih, 'Aljabar', 88],
            [$siswaLain, 'Geometri', 92],
        ] as [$siswa, $aktivitas, $nilai]) {
            $this->post(route('grades.store'), [
                'user_id' => $siswa->id,
                'activity' => $aktivitas,
                'score' => $nilai,
                'reason' => 'Nilai untuk audit.',
            ])->assertRedirect(route('grades.index'));
        }

        $response = $this->get(route('grades.history.export', ['user_id' => $siswaTerpilih->id]))
            ->assertOk()
            ->assertDownload('riwayat-perubahan-nilai.csv');
        $csv = $response->streamedContent();

        $this->assertStringContainsString('Waktu;Aksi;"Nama Siswa Sebelum"', $csv);
        $this->assertStringContainsString($siswaTerpilih->name, $csv);
        $this->assertStringNotContainsString($siswaLain->name, $csv);
        $this->assertStringContainsString('Nilai untuk audit.', $csv);
    }

    public function test_riwayat_nilai_mengikuti_filter_aktivitas_dan_rentang_skor(): void
    {
        $siswa = $this->buatSiswa();
        $this->post(route('grades.store'), [
            'user_id' => $siswa->id,
            'activity' => 'Aljabar Dasar',
            'score' => 40,
            'reason' => 'Nilai awal.',
        ])->assertRedirect(route('grades.index'));

        $nilai = Grade::where('activity', 'Aljabar Dasar')->firstOrFail();
        $this->put(route('grades.update', $nilai), [
            'user_id' => $siswa->id,
            'activity' => 'Geometri Dasar',
            'score' => 90,
            'reason' => 'Nilai dikoreksi.',
        ])->assertRedirect(route('grades.index'));

        $filters = [
            'search' => 'Aljabar',
            'score_min' => 85,
            'score_max' => 95,
        ];
        $this->get(route('grades.index', $filters))
            ->assertOk()
            ->assertViewHas('history', fn ($history) => $history->total() === 1
                && $history->first()->action === 'updated'
                && (int) $history->first()->score_after === 90);

        $response = $this->get(route('grades.history.export', $filters))
            ->assertOk()
            ->assertDownload('riwayat-perubahan-nilai.csv');
        $csv = $response->streamedContent();

        $this->assertStringContainsString('Aljabar Dasar', $csv);
        $this->assertStringContainsString('Geometri Dasar', $csv);
        $this->assertStringNotContainsString('Nilai awal.', $csv);
    }

    public function test_template_csv_impor_nilai_dapat_diunduh(): void
    {
        $response = $this->get(route('grades.template'))
            ->assertOk()
            ->assertDownload('template-impor-nilai.csv');

        $this->assertStringContainsString('email_siswa;activity;score;reason', $response->streamedContent());
    }

    public function test_pengajar_dapat_mengimpor_csv_nilai_dan_membuat_riwayat(): void
    {
        $siswaPertama = $this->buatSiswa();
        $siswaKedua = User::factory()->create(['role' => 'siswa']);
        $csv = "email_siswa;activity;score;reason\n"
            ."{$siswaPertama->email};Kuis Aljabar;88;Hasil penilaian\n"
            ."{$siswaKedua->email};Latihan Pecahan;91;Tugas susulan\n";

        $this->post(route('grades.import'), [
            'file' => UploadedFile::fake()->createWithContent('nilai.csv', "\xEF\xBB\xBF".$csv),
        ])->assertRedirect(route('grades.index'))
            ->assertSessionHas('success', '2 nilai berhasil diimpor.');

        $this->assertDatabaseCount('grades', 2);
        $this->assertDatabaseCount('grade_histories', 2);
        $this->assertDatabaseHas('grades', [
            'user_id' => $siswaPertama->id,
            'activity' => 'Kuis Aljabar',
            'score' => 88,
        ]);
        $this->assertDatabaseHas('grade_histories', [
            'student_after_id' => $siswaKedua->id,
            'action' => 'created',
            'changed_by' => $this->pengajar->id,
        ]);
    }

    public function test_impor_csv_membatalkan_semua_baris_jika_ada_nilai_tidak_valid(): void
    {
        $siswa = $this->buatSiswa();
        $csv = "email_siswa;activity;score;reason\n"
            ."{$siswa->email};Nilai Valid;88;Alasan valid\n"
            ."{$siswa->email};Nilai Invalid;101;Alasan tidak valid\n";

        $this->from(route('grades.index'))
            ->post(route('grades.import'), [
                'file' => UploadedFile::fake()->createWithContent('nilai.csv', $csv),
            ])
            ->assertRedirect(route('grades.index'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('grades', 0);
        $this->assertDatabaseCount('grade_histories', 0);
    }

    public function test_impor_csv_menolak_email_yang_bukan_milik_siswa(): void
    {
        $csv = "email_siswa;activity;score;reason\n"
            ."{$this->pengajar->email};Kuis Aljabar;88;Nilai salah sasaran\n";

        $this->from(route('grades.index'))
            ->post(route('grades.import'), [
                'file' => UploadedFile::fake()->createWithContent('nilai.csv', $csv),
            ])
            ->assertRedirect(route('grades.index'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('grades', 0);
    }

    public function test_siswa_tidak_dapat_mengimpor_csv_nilai(): void
    {
        $this->actingAs($this->buatSiswa())
            ->post(route('grades.import'), [
                'file' => UploadedFile::fake()->createWithContent(
                    'nilai.csv',
                    "email_siswa;activity;score;reason\n"
                ),
            ])
            ->assertForbidden();
    }

    public function test_pengajar_dapat_menyimpan_nilai_siswa(): void
    {
        $siswa = $this->buatSiswa();

        $this->post('/nilai', [
            'user_id' => $siswa->id,
            'activity' => 'Kuis Aljabar',
            'score' => 88,
            'reason' => 'Hasil penilaian kuis.',
        ])->assertRedirect(route('grades.index'));

        $this->assertDatabaseHas('grades', [
            'user_id' => $siswa->id,
            'activity' => 'Kuis Aljabar',
            'score' => 88,
            'reason' => 'Hasil penilaian kuis.',
        ]);
        $this->assertDatabaseHas('grade_histories', [
            'action' => 'created',
            'student_after_id' => $siswa->id,
            'score_after' => 88,
            'changed_by' => $this->pengajar->id,
        ]);
    }

    public function test_nilai_hanya_menerima_siswa_dan_skor_dalam_rentang_valid(): void
    {
        $this->post('/nilai', [
            'user_id' => $this->pengajar->id,
            'activity' => 'Kuis Aljabar',
            'score' => 101,
            'reason' => 'Skor tidak valid.',
        ])->assertSessionHasErrors(['user_id', 'score']);

        $this->get('/nilai')
            ->assertOk()
            ->assertSee('user id yang dipilih tidak ditemukan.')
            ->assertSee('score tidak boleh lebih besar dari 100.')
            ->assertSee('value="Kuis Aljabar"', false)
            ->assertSee('value="101"', false);

        $this->assertDatabaseCount('grades', 0);
    }

    public function test_pengajar_dapat_memperbarui_nilai(): void
    {
        $siswa = $this->buatSiswa();
        $nilai = $this->buatNilai($siswa);

        $this->put(route('grades.update', $nilai), [
            'user_id' => $siswa->id,
            'activity' => 'Latihan Matematika Revisi',
            'score' => 95,
            'reason' => 'Jawaban dikoreksi.',
        ])->assertRedirect(route('grades.index'));

        $this->assertDatabaseHas('grades', [
            'id' => $nilai->id,
            'activity' => 'Latihan Matematika Revisi',
            'score' => 95,
            'reason' => 'Jawaban dikoreksi.',
        ]);
        $this->assertDatabaseHas('grade_histories', [
            'grade_id' => $nilai->id,
            'action' => 'updated',
            'score_before' => 82,
            'score_after' => 95,
            'reason_change' => 'Jawaban dikoreksi.',
        ]);
    }

    public function test_input_edit_dan_record_tetap_terjaga_saat_validasi_gagal(): void
    {
        $siswa = $this->buatSiswa();
        $nilai = $this->buatNilai($siswa);

        $this->from(route('grades.index'))
            ->put(route('grades.update', $nilai), [
                'grade_id' => $nilai->id,
                'user_id' => $siswa->id,
                'activity' => 'Latihan Revisi',
                'score' => 101,
                'reason' => 'Alasan revisi.',
            ])
            ->assertRedirect(route('grades.index'))
            ->assertSessionHasErrors(['score']);

        $this->get(route('grades.index'))
            ->assertOk()
            ->assertSee('<details open>', false)
            ->assertSee('value="Latihan Revisi"', false)
            ->assertSee('value="101"', false)
            ->assertSee('Alasan revisi.')
            ->assertSee('score tidak boleh lebih besar dari 100.');

        $this->assertDatabaseHas('grades', [
            'id' => $nilai->id,
            'activity' => 'Latihan Matematika',
            'score' => 82,
        ]);
    }

    public function test_pengajar_dapat_menghapus_nilai(): void
    {
        $siswa = $this->buatSiswa();
        $nilai = $this->buatNilai($siswa);

        $this->delete(route('grades.destroy', $nilai), [
            'reason' => 'Nilai tercatat pada siswa yang salah.',
        ])
            ->assertRedirect(route('grades.index'));

        $this->assertDatabaseMissing('grades', ['id' => $nilai->id]);
        $this->assertDatabaseHas('grade_histories', [
            'grade_id' => null,
            'action' => 'deleted',
            'student_before_id' => $siswa->id,
            'score_before' => 82,
            'reason_change' => 'Nilai tercatat pada siswa yang salah.',
        ]);
    }

    public function test_halaman_nilai_meminta_konfirmasi_sebelum_menghapus(): void
    {
        $siswa = $this->buatSiswa();
        $this->buatNilai($siswa);

        $this->get('/nilai')
            ->assertOk()
            ->assertSee("confirm('Yakin ingin menghapus nilai ini? Tindakan ini tidak dapat dibatalkan.')", false);
    }

    private function buatSiswa(): User
    {
        return User::factory()->create(['role' => 'siswa']);
    }

    private function buatNilai(User $siswa): Grade
    {
        return Grade::create([
            'user_id' => $siswa->id,
            'activity' => 'Latihan Matematika',
            'score' => 82,
            'reason' => 'Penilaian awal.',
        ]);
    }
}
