<?php

namespace Tests\Feature;

use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi10TugasTest extends TestCase
{
    use RefreshDatabase;

    protected User $pengajar;
    protected User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengajar = User::factory()->create([
            'role' => 'pengajar',
        ]);

        $this->siswa = User::factory()->create([
            'role' => 'siswa',
        ]);
    }

    public function test_pengajar_bisa_melihat_daftar_tugas_yang_dibuatnya(): void
    {
        Tugas::create([
            'user_id'     => $this->pengajar->id,
            'judul'       => 'Latihan Bab 2',
            'kelas'       => '8A',
            'batas_waktu' => now()->addDays(2),
            'status'      => 'aktif',
        ]);

        $response = $this->actingAs($this->pengajar)->get(route('dashboard.pengajar'));

        $response->assertStatus(200);
        $response->assertSee('PBI-10 Tugas');
        $response->assertSee('Latihan Bab 2');
        $response->assertSee('8A');
    }

    public function test_pengajar_bisa_membuat_tugas_baru(): void
    {
        $payload = [
            'judul'       => 'Tugas Baru Matematika',
            'deskripsi'   => 'Petunjuk pengerjaan',
            'kelas'       => '8B',
            'batas_waktu' => now()->addDays(3)->format('Y-m-d H:i:s'),
        ];

        $response = $this->actingAs($this->pengajar)->post(route('tugas.store'), $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('tugas', [
            'judul'   => 'Tugas Baru Matematika',
            'kelas'   => '8B',
            'user_id' => $this->pengajar->id,
            'status'  => 'terbit',
        ]);
    }

    public function test_pengajar_bisa_mengubah_informasi_tugas(): void
    {
        $tugas = Tugas::create([
            'user_id'     => $this->pengajar->id,
            'judul'       => 'Judul Awal',
            'kelas'       => '8A',
            'batas_waktu' => now()->addDays(2),
            'status'      => 'aktif',
        ]);

        $response = $this->actingAs($this->pengajar)->put(route('tugas.update', $tugas), [
            'judul'     => 'Judul Diperbarui',
            'kelas'     => '9A',
            'deskripsi' => 'Deskripsi baru',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tugas', [
            'id_tugas' => $tugas->id_tugas,
            'judul'    => 'Judul Diperbarui',
            'kelas'    => '9A',
        ]);
    }

    public function test_pengajar_bisa_memperpanjang_batas_waktu(): void
    {
        $tugas = Tugas::create([
            'user_id'     => $this->pengajar->id,
            'judul'       => 'Tugas Tenggat',
            'kelas'       => '8A',
            'batas_waktu' => now()->addDay(),
            'status'      => 'ditutup',
        ]);

        $tenggatBaru = now()->addDays(7)->format('Y-m-d H:i:s');

        $response = $this->actingAs($this->pengajar)->patch(route('tugas.perpanjang', $tugas), [
            'batas_waktu' => $tenggatBaru,
        ]);

        $response->assertRedirect();
        $tugas->refresh();
        $this->assertEquals('aktif', $tugas->status);
    }

    public function test_pengajar_bisa_membuka_dan_menutup_tugas(): void
    {
        $tugas = Tugas::create([
            'user_id'     => $this->pengajar->id,
            'judul'       => 'Tugas Toggle',
            'kelas'       => '8A',
            'batas_waktu' => now()->addDays(2),
            'status'      => 'aktif',
        ]);

        // Tutup
        $this->actingAs($this->pengajar)->patch(route('tugas.status', $tugas));
        $this->assertEquals('ditutup', $tugas->fresh()->status);

        // Buka lagi
        $this->actingAs($this->pengajar)->patch(route('tugas.status', $tugas));
        $this->assertEquals('aktif', $tugas->fresh()->status);
    }

    public function test_tugas_tidak_dihapus_jika_sudah_ada_pengumpulan_melainkan_ditutup(): void
    {
        $tugas = Tugas::create([
            'user_id'     => $this->pengajar->id,
            'judul'       => 'Tugas Dengan Pengumpulan',
            'kelas'       => '8A',
            'batas_waktu' => now()->addDays(2),
            'status'      => 'aktif',
        ]);

        // Simulasikan siswa mengumpulkan
        PengumpulanTugas::create([
            'tugas_id'    => $tugas->id,
            'user_id'     => $this->siswa->id,
            'waktu_kirim' => now(),
            'status'      => 'terkirim',
        ]);

        $response = $this->actingAs($this->pengajar)->delete(route('tugas.destroy', $tugas));

        $response->assertRedirect();
        $this->assertDatabaseHas('tugas', [
            'id_tugas' => $tugas->id_tugas,
            'status'   => 'tutup',
        ]);
    }

    public function test_tugas_terhapus_jika_belum_ada_pengumpulan(): void
    {
        $tugas = Tugas::create([
            'user_id'     => $this->pengajar->id,
            'judul'       => 'Tugas Tanpa Pengumpulan',
            'kelas'       => '8A',
            'batas_waktu' => now()->addDays(2),
            'status'      => 'aktif',
        ]);

        $response = $this->actingAs($this->pengajar)->delete(route('tugas.destroy', $tugas));

        $response->assertRedirect();
        $this->assertDatabaseMissing('tugas', [
            'id_tugas' => $tugas->id_tugas,
        ]);
    }

    public function test_siswa_bisa_membaca_daftar_tugas(): void
    {
        Tugas::create([
            'user_id'     => $this->pengajar->id,
            'judul'       => 'Tugas Membaca Siswa',
            'kelas'       => '8A',
            'batas_waktu' => now()->addDays(2),
            'status'      => 'aktif',
        ]);

        $response = $this->actingAs($this->siswa)->get(route('dashboard.siswa'));

        $response->assertStatus(200);
        $response->assertSee('Tugas Membaca Siswa');
    }

    public function test_siswa_tidak_bisa_membuat_tugas(): void
    {
        $payload = [
            'judul'       => 'Tugas Ilegal dari Siswa',
            'kelas'       => '8A',
            'batas_waktu' => now()->addDays(3)->format('Y-m-d H:i:s'),
        ];

        $response = $this->actingAs($this->siswa)->post(route('tugas.store'), $payload);
        $response->assertStatus(403);
    }

    public function test_pengajar_bisa_mengatur_dan_mengubah_metode_pengumpulan(): void
    {
        $response = $this->actingAs($this->pengajar)->post(route('tugas.store'), [
            'judul'              => 'Tugas Presentasi Video',
            'kelas'              => '10A',
            'batas_waktu'        => now()->addDays(4)->format('Y-m-d H:i:s'),
            'metode_pengumpulan' => 'tautan',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tugas', [
            'judul'              => 'Tugas Presentasi Video',
            'metode_pengumpulan' => 'tautan',
        ]);

        $tugas = Tugas::where('judul', 'Tugas Presentasi Video')->firstOrFail();

        $this->actingAs($this->pengajar)->put(route('tugas.update', $tugas), [
            'judul'              => 'Tugas Esai Singkat',
            'kelas'              => '10A',
            'metode_pengumpulan' => 'ketikan',
        ])->assertRedirect();

        $this->assertDatabaseHas('tugas', [
            'id_tugas'           => $tugas->id_tugas,
            'judul'              => 'Tugas Esai Singkat',
            'metode_pengumpulan' => 'ketikan',
        ]);
    }

    public function test_metode_pengumpulan_tidak_valid_ditolak_validasi(): void
    {
        $response = $this->actingAs($this->pengajar)->post(route('tugas.store'), [
            'judul'              => 'Tugas Invalid Metode',
            'kelas'              => '8A',
            'batas_waktu'        => now()->addDays(2)->format('Y-m-d H:i:s'),
            'metode_pengumpulan' => 'telepati',
        ]);

        $response->assertSessionHasErrors('metode_pengumpulan');
    }

    public function test_pengajar_bisa_menduplikat_tugas_ke_kelas_lain(): void
    {
        $tugas = Tugas::create([
            'user_id'            => $this->pengajar->id,
            'judul'              => 'Latihan Integral',
            'deskripsi'          => 'Kerjakan nomor 1-5.',
            'kelas'              => '11A',
            'batas_waktu'        => now()->addDays(2),
            'metode_pengumpulan' => 'ketikan',
            'status'             => 'aktif',
        ]);

        $this->actingAs($this->pengajar)->post(route('tugas.duplikat', $tugas), [
            'kelas'       => '11B',
            'batas_waktu' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertDatabaseHas('tugas', [
            'judul'              => 'Latihan Integral',
            'kelas'              => '11B',
            'metode_pengumpulan' => 'ketikan',
            'status'             => 'terbit',
        ]);
    }

    public function test_pengajar_bisa_mengekspor_rekap_tugas_csv_dan_siswa_ditolak(): void
    {
        Tugas::create([
            'user_id'     => $this->pengajar->id,
            'judul'       => 'Tugas Ekspor CSV',
            'kelas'       => '8C',
            'batas_waktu' => now()->addDays(2),
            'status'      => 'aktif',
        ]);

        $this->actingAs($this->siswa)->get(route('tugas.ekspor'))->assertStatus(403);

        $res = $this->actingAs($this->pengajar)->get(route('tugas.ekspor'));
        $res->assertOk();
        $this->assertStringContainsString('text/csv', (string) $res->headers->get('Content-Type'));
        $this->assertStringContainsString('Tugas Ekspor CSV', $res->getContent());
    }

    public function test_membuat_tugas_mencatat_log_audit(): void
    {
        $this->actingAs($this->pengajar)->post(route('tugas.store'), [
            'judul'       => 'Tugas Tercatat Audit',
            'kelas'       => '7D',
            'batas_waktu' => now()->addDays(2)->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertDatabaseHas('log_audit', [
            'id_pengguna'     => $this->pengajar->id,
            'aksi'            => 'buat',
            'tabel_terdampak' => 'tugas',
        ]);
    }
}

