<?php

namespace Tests\Feature;

use App\Models\BalasanDiskusi;
use App\Models\TopikDiskusi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi16ForumDiskusiTest extends TestCase
{
    use RefreshDatabase;

    public function test_siswa_dan_pengajar_bisa_melihat_daftar_topik_diskusi(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);
        TopikDiskusi::create([
            'id_pembuat' => $siswa->id,
            'judul' => 'Pertanyaan Persamaan Kuadrat',
            'isi' => 'Bagaimana cara menentukan akar persamaan kuadrat?',
            'status' => 'terbuka',
        ]);

        $response = $this->actingAs($siswa)->get(route('forum.index'));

        $response->assertStatus(200);
        $response->assertSee('Pertanyaan Persamaan Kuadrat');
    }

    public function test_siswa_bisa_membuat_topik_diskusi_baru(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);

        $response = $this->actingAs($siswa)->post(route('forum.store'), [
            'judul' => 'Diskusi Hukum Newton 2',
            'isi' => 'Mohon penjelasan rumus F = m x a beserta contoh soalnya.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('topik_diskusi', [
            'id_pembuat' => $siswa->id,
            'judul' => 'Diskusi Hukum Newton 2',
            'status' => 'buka',
        ]);
    }

    public function test_pembuat_bisa_mengubah_informasi_topik_diskusi(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);
        $topik = TopikDiskusi::create([
            'id_pembuat' => $siswa->id,
            'judul' => 'Judul Awal',
            'isi' => 'Isi awal diskusi',
            'status' => 'terbuka',
        ]);

        $response = $this->actingAs($siswa)->put(route('forum.update', $topik->id_topik_diskusi), [
            'judul' => 'Judul Setelah Diedit',
            'isi' => 'Isi diskusi setelah diperbarui',
        ]);

        $response->assertRedirect(route('forum.show', $topik->id_topik_diskusi));
        $this->assertDatabaseHas('topik_diskusi', [
            'id_topik_diskusi' => $topik->id_topik_diskusi,
            'judul' => 'Judul Setelah Diedit',
        ]);
    }

    public function test_siswa_dan_pengajar_bisa_mengirim_balasan_pada_topik_terbuka(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);
        $pengajar = User::factory()->create(['role' => 'pengajar']);

        $topik = TopikDiskusi::create([
            'id_pembuat' => $siswa->id,
            'judul' => 'Tanya Materi Biologi Sel',
            'isi' => 'Apa fungsi utama mitokondria?',
            'status' => 'terbuka',
        ]);

        $response = $this->actingAs($pengajar)->post(route('forum.balasan.store', $topik->id_topik_diskusi), [
            'isi' => 'Mitokondria berfungsi sebagai pusat respirasi seluler penghasil ATP.',
        ]);

        $response->assertRedirect(route('forum.show', $topik->id_topik_diskusi));
        $this->assertDatabaseHas('balasan_diskusi', [
            'id_topik_diskusi' => $topik->id_topik_diskusi,
            'id_penulis' => $pengajar->id,
        ]);
    }

    public function test_pengajar_bisa_menandai_satu_jawaban_utama_per_topik(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);
        $pengajar = User::factory()->create(['role' => 'pengajar']);

        $topik = TopikDiskusi::create([
            'id_pembuat' => $siswa->id,
            'judul' => 'Tanya Rumus Fisika',
            'isi' => 'Bagaimana rumus energi kinetik?',
            'status' => 'terbuka',
        ]);

        $balasan1 = BalasanDiskusi::create([
            'id_topik_diskusi' => $topik->id_topik_diskusi,
            'id_penulis' => $siswa->id,
            'isi' => 'EK = 1/2 m v^2',
            'diterima_sebagai_jawaban_utama' => true,
        ]);

        $balasan2 = BalasanDiskusi::create([
            'id_topik_diskusi' => $topik->id_topik_diskusi,
            'id_penulis' => $pengajar->id,
            'isi' => 'Benar, EK = 1/2 * m * v^2 dengan satuan Joule.',
            'diterima_sebagai_jawaban_utama' => false,
        ]);

        $this->actingAs($pengajar)->patch(route('forum.balasan.jawaban-utama', [
            $topik->id_topik_diskusi,
            $balasan2->id_balasan,
        ]));

        $this->assertDatabaseHas('balasan_diskusi', [
            'id_balasan' => $balasan1->id_balasan,
            'diterima_sebagai_jawaban_utama' => 0,
        ]);
        $this->assertDatabaseHas('balasan_diskusi', [
            'id_balasan' => $balasan2->id_balasan,
            'diterima_sebagai_jawaban_utama' => 1,
        ]);
    }

    public function test_menghapus_topik_otomatis_menghapus_seluruh_balasannya(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);

        $topik = TopikDiskusi::create([
            'id_pembuat' => $siswa->id,
            'judul' => 'Topik Akan Dihapus',
            'isi' => 'Isi topik yang akan dihapus',
            'status' => 'terbuka',
        ]);

        $balasan = BalasanDiskusi::create([
            'id_topik_diskusi' => $topik->id_topik_diskusi,
            'id_penulis' => $siswa->id,
            'isi' => 'Balasan ikut terhapus',
        ]);

        $this->actingAs($siswa)->delete(route('forum.destroy', $topik->id_topik_diskusi));

        $this->assertDatabaseMissing('topik_diskusi', ['id_topik_diskusi' => $topik->id_topik_diskusi]);
        $this->assertDatabaseMissing('balasan_diskusi', ['id_balasan' => $balasan->id_balasan]);
    }

    public function test_siswa_diblokir_403_saat_mengubah_menghapus_topik_siswa_lain_atau_mengubah_status(): void
    {
        $pembuat = User::factory()->create(['role' => 'siswa']);
        $siswaLain = User::factory()->create(['role' => 'siswa']);

        $topik = TopikDiskusi::create([
            'id_pembuat' => $pembuat->id,
            'judul' => 'Topik Milik Siswa A',
            'isi' => 'Isi diskusi siswa A',
            'status' => 'terbuka',
        ]);

        $this->actingAs($siswaLain)
            ->put(route('forum.update', $topik->id_topik_diskusi), [
                'judul' => 'Coba Ubah Paksa',
                'isi' => 'Tidak boleh berubah',
            ])
            ->assertStatus(403);

        $this->actingAs($siswaLain)
            ->delete(route('forum.destroy', $topik->id_topik_diskusi))
            ->assertStatus(403);

        $this->actingAs($pembuat)
            ->patch('/forum/' . $topik->id_topik_diskusi, [
                'status' => 'tertutup',
            ])
            ->assertStatus(403);

        $this->assertDatabaseHas('topik_diskusi', [
            'id_topik_diskusi' => $topik->id_topik_diskusi,
            'judul' => 'Topik Milik Siswa A',
        ]);
    }
}
