<?php

namespace Tests\Feature;

use App\Models\Grade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('PBI-13 Nilai Siswa')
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

        $this->delete(route('grades.destroy', $nilai))
            ->assertRedirect(route('grades.index'));

        $this->assertDatabaseMissing('grades', ['id' => $nilai->id]);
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
