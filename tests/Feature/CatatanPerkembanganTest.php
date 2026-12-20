<?php

namespace Tests\Feature;

use App\Models\ProgressNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatatanPerkembanganTest extends TestCase
{
    use RefreshDatabase;

    protected User $pengajar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengajar = User::factory()->create(['role' => 'pengajar']);
        $this->actingAs($this->pengajar);
    }

    public function test_pengajar_dapat_melihat_daftar_catatan_perkembangan(): void
    {
        $siswa = $this->buatSiswa();
        ProgressNote::create([
            'user_id' => $siswa->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Mulai aktif bertanya di kelas.',
        ]);

        $this->get('/catatan')
            ->assertOk()
            ->assertSee('PBI-15 Catatan Perkembangan')
            ->assertSee($siswa->name)
            ->assertSee($this->pengajar->name)
            ->assertSee('Mulai aktif bertanya di kelas.');
    }

    public function test_pengajar_dapat_memfilter_catatan_menurut_siswa_dan_kata_kunci(): void
    {
        $siswaA = $this->buatSiswa();
        $siswaB = User::factory()->create([
            'name' => 'Siswa Budi',
            'role' => 'siswa',
        ]);
        ProgressNote::create([
            'user_id' => $siswaA->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Aktif mengikuti diskusi.',
        ]);
        ProgressNote::create([
            'user_id' => $siswaB->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Perlu latihan membaca.',
        ]);

        $this->get('/catatan?search=Aktif')
            ->assertOk()
            ->assertSee('Aktif mengikuti diskusi.')
            ->assertDontSee('Perlu latihan membaca.');

        $this->get('/catatan?user_id='.$siswaB->id)
            ->assertOk()
            ->assertSee('Perlu latihan membaca.')
            ->assertDontSee('Aktif mengikuti diskusi.');
    }

    public function test_pengajar_dapat_menyimpan_catatan_untuk_siswa(): void
    {
        $siswa = $this->buatSiswa();

        $this->post('/catatan', [
            'user_id' => $siswa->id,
            'note' => 'Menunjukkan kemajuan dalam membaca.',
        ])->assertRedirect(route('progress-notes.index'));

        $this->assertDatabaseHas('progress_notes', [
            'user_id' => $siswa->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Menunjukkan kemajuan dalam membaca.',
        ]);
    }

    public function test_catatan_memerlukan_siswa_valid_dan_isi(): void
    {
        $this->post('/catatan', [
            'user_id' => $this->pengajar->id,
            'note' => 'Catatan harus tetap terisi setelah validasi gagal.',
        ])->assertSessionHasErrors(['user_id']);

        $this->get('/catatan')
            ->assertOk()
            ->assertSee('user id yang dipilih tidak ditemukan.')
            ->assertSee('Catatan harus tetap terisi setelah validasi gagal.');

        $this->assertDatabaseCount('progress_notes', 0);
    }

    public function test_pengajar_dapat_memperbarui_catatan_miliknya(): void
    {
        $siswa = $this->buatSiswa();
        $catatan = $this->buatCatatan($siswa);

        $this->put(route('progress-notes.update', $catatan), [
            'user_id' => $siswa->id,
            'note' => 'Sudah menyelesaikan latihan mandiri.',
        ])->assertRedirect(route('progress-notes.index'));

        $this->assertDatabaseHas('progress_notes', [
            'id' => $catatan->id,
            'note' => 'Sudah menyelesaikan latihan mandiri.',
        ]);
    }

    public function test_input_edit_dan_catatan_tetap_terjaga_saat_validasi_gagal(): void
    {
        $siswa = $this->buatSiswa();
        $catatan = $this->buatCatatan($siswa);

        $this->from(route('progress-notes.index'))
            ->put(route('progress-notes.update', $catatan), [
                'progress_note_id' => $catatan->id,
                'user_id' => $this->pengajar->id,
                'note' => 'Catatan revisi yang harus tetap terlihat.',
                'return_to' => 'catatan',
            ])
            ->assertRedirect(route('progress-notes.index'))
            ->assertSessionHasErrors(['user_id']);

        $this->get(route('progress-notes.index'))
            ->assertOk()
            ->assertSee('<details open>', false)
            ->assertSee('Catatan revisi yang harus tetap terlihat.')
            ->assertSee('user id yang dipilih tidak ditemukan.');

        $this->assertDatabaseHas('progress_notes', [
            'id' => $catatan->id,
            'note' => 'Catatan awal perkembangan.',
        ]);
    }

    public function test_pengajar_dapat_menghapus_catatan_miliknya(): void
    {
        $siswa = $this->buatSiswa();
        $catatan = $this->buatCatatan($siswa);

        $this->delete(route('progress-notes.destroy', $catatan))
            ->assertRedirect(route('progress-notes.index'));

        $this->assertDatabaseMissing('progress_notes', ['id' => $catatan->id]);
    }

    public function test_halaman_catatan_meminta_konfirmasi_sebelum_menghapus(): void
    {
        $siswa = $this->buatSiswa();
        $this->buatCatatan($siswa);

        $this->get('/catatan')
            ->assertOk()
            ->assertSee("confirm('Yakin ingin menghapus catatan perkembangan ini? Tindakan ini tidak dapat dibatalkan.')", false);
    }

    public function test_pengajar_tidak_dapat_mengubah_atau_menghapus_catatan_milik_pengajar_lain(): void
    {
        $siswa = $this->buatSiswa();
        $pengajarLain = User::factory()->create(['role' => 'pengajar']);
        $catatan = ProgressNote::create([
            'user_id' => $siswa->id,
            'created_by' => $pengajarLain->id,
            'note' => 'Catatan pribadi pengajar lain.',
        ]);

        $this->put(route('progress-notes.update', $catatan), [
            'user_id' => $siswa->id,
            'note' => 'Perubahan tidak diizinkan.',
        ])->assertForbidden();

        $this->delete(route('progress-notes.destroy', $catatan))
            ->assertForbidden();

        $this->assertDatabaseHas('progress_notes', [
            'id' => $catatan->id,
            'note' => 'Catatan pribadi pengajar lain.',
        ]);
    }

    private function buatSiswa(): User
    {
        return User::factory()->create(['role' => 'siswa']);
    }

    private function buatCatatan(User $siswa): ProgressNote
    {
        return ProgressNote::create([
            'user_id' => $siswa->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Catatan awal perkembangan.',
        ]);
    }
}
