<?php

namespace Tests\Feature;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Sprint1PengumumanAndAuthTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pengajar;
    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'email'    => 'admin@belajaryuk.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]);

        $this->pengajar = User::factory()->create([
            'email'    => 'pengajar@belajaryuk.com',
            'password' => bcrypt('password'),
            'role'     => 'pengajar',
        ]);

        $this->siswa = User::factory()->create([
            'email'    => 'siswa@belajaryuk.com',
            'password' => bcrypt('password'),
            'role'     => 'siswa',
        ]);
    }

    /**
     * Test INF-01: Login dengan role admin mengarahkan ke dashboard admin.
     */
    public function test_login_redirects_to_correct_dashboard_based_on_role(): void
    {
        $response = $this->post('/login', [
            'email'    => 'admin@belajaryuk.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_teacher_login_redirects_directly_to_pbi_page(): void
    {
        $response = $this->withSession([
            'url.intended' => route('pengajar.pengumuman'),
        ])->post('/login', [
            'email'    => 'pengajar@belajaryuk.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('attendance.index'));
        $this->assertAuthenticatedAs($this->pengajar);
    }

    /**
     * Test INF-01: User yang sudah login tidak mengalami redirect loop saat akses / atau /login.
     */
    public function test_authenticated_user_accessing_root_or_login_redirects_to_dashboard(): void
    {
        // Admin akses root
        $responseAdmin = $this->actingAs($this->admin)->get('/');
        $responseAdmin->assertRedirect(route('admin.dashboard'));

        // Siswa akses /login (middleware guest)
        $responseSiswa = $this->actingAs($this->siswa)->get('/login');
        $responseSiswa->assertRedirect(route('siswa.dashboard'));

        // Guest akses root (setelah logout)
        $this->post('/logout');
        $responseGuest = $this->get('/');
        $responseGuest->assertRedirect(route('login'));
    }

    /**
     * Test INF-01: Halaman registrasi dapat diakses (GET /register).
     */
    public function test_register_page_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Daftar Akun Baru');
    }

    /**
     * Test INF-01: Pengguna baru dapat mendaftar dan otomatis menjadi siswa.
     */
    public function test_user_can_register_as_siswa(): void
    {
        $response = $this->post('/register', [
            'name'                  => 'Budi Siswa Baru',
            'email'                 => 'budibaru@belajaryuk.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('siswa.dashboard'));
        $this->assertDatabaseHas('users', [
            'name'  => 'Budi Siswa Baru',
            'email' => 'budibaru@belajaryuk.com',
            'role'  => 'siswa',
        ]);

        $this->assertAuthenticated();
    }

    /**
     * Test INF-01: Registrasi gagal jika konfirmasi password tidak cocok.
     */
    public function test_registration_fails_if_passwords_do_not_match(): void
    {
        $response = $this->post('/register', [
            'name'                  => 'Budi Mismatch',
            'email'                 => 'mismatch@belajaryuk.com',
            'password'              => 'password123',
            'password_confirmation' => 'berbeda123',
        ]);

        $response->assertSessionHasErrors(['password']);
        $this->assertDatabaseMissing('users', [
            'email' => 'mismatch@belajaryuk.com',
        ]);
    }

    /**
     * Test INF-01 / INF-02: Siswa dilarang mengakses rute admin (403 Forbidden).
     */
    public function test_siswa_cannot_access_admin_pengumuman_page(): void
    {
        $response = $this->actingAs($this->siswa)->get('/admin/pengumuman');

        $response->assertStatus(403);
    }

    /**
     * Test PBI-19: Admin dapat melihat daftar pengumuman (GET).
     */
    public function test_admin_can_view_pengumuman_list(): void
    {
        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Pengumuman Penting Libur',
            'isi'            => 'Sekolah libur mulai besok.',
            'tanggal_tayang' => now(),
            'peran_sasaran'  => 'semua',
            'status'         => 'tayang',
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/pengumuman');

        $response->assertStatus(200);
        $response->assertSee('Pengumuman Penting Libur');
    }

    /**
     * Test PBI-19: Admin dapat membuat pengumuman baru (POST).
     */
    public function test_admin_can_create_new_pengumuman(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/pengumuman', [
            'judul'          => 'Ujian Tengah Semester',
            'isi'            => 'Harap persiapkan diri untuk ujian.',
            'tanggal_tayang' => now()->format('Y-m-d H:i:s'),
            'peran_sasaran'  => 'siswa',
            'status'         => 'tayang',
        ]);

        $response->assertRedirect(route('admin.pengumuman.index'));
        $this->assertDatabaseHas('pengumuman', [
            'judul'         => 'Ujian Tengah Semester',
            'peran_sasaran' => 'siswa',
            'id_pembuat'    => $this->admin->id,
        ]);
    }

    /**
     * Test PBI-19: Admin dapat mengubah pengumuman (PUT).
     */
    public function test_admin_can_update_pengumuman(): void
    {
        $pengumuman = Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Judul Lama',
            'isi'            => 'Isi lama.',
            'tanggal_tayang' => now(),
            'peran_sasaran'  => 'semua',
            'status'         => 'tayang',
        ]);

        $response = $this->actingAs($this->admin)->put("/admin/pengumuman/{$pengumuman->id_pengumuman}", [
            'judul'          => 'Judul Diperbarui',
            'isi'            => 'Isi baru yang telah diperbarui.',
            'tanggal_tayang' => now()->format('Y-m-d H:i:s'),
            'peran_sasaran'  => 'semua',
            'status'         => 'tayang',
        ]);

        $response->assertRedirect(route('admin.pengumuman.index'));
        $this->assertDatabaseHas('pengumuman', [
            'id_pengumuman' => $pengumuman->id_pengumuman,
            'judul'         => 'Judul Diperbarui',
        ]);
    }

    /**
     * Test PBI-19: Admin dapat menarik / mengubah status pengumuman (PATCH).
     */
    public function test_admin_can_change_pengumuman_status(): void
    {
        $pengumuman = Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Pengumuman Ditarik',
            'isi'            => 'Isi pengumuman.',
            'tanggal_tayang' => now(),
            'peran_sasaran'  => 'semua',
            'status'         => 'tayang',
        ]);

        $response = $this->actingAs($this->admin)->patch("/admin/pengumuman/{$pengumuman->id_pengumuman}/status", [
            'status' => 'draf',
        ]);

        $response->assertRedirect(route('admin.pengumuman.index'));
        $this->assertDatabaseHas('pengumuman', [
            'id_pengumuman' => $pengumuman->id_pengumuman,
            'status'        => 'draf',
        ]);
    }

    /**
     * Test PBI-19: Admin dapat menghapus pengumuman (DELETE).
     */
    public function test_admin_can_delete_pengumuman(): void
    {
        $pengumuman = Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Pengumuman Dihapus',
            'isi'            => 'Isi pengumuman.',
            'tanggal_tayang' => now(),
            'peran_sasaran'  => 'semua',
            'status'         => 'tayang',
        ]);

        $response = $this->actingAs($this->admin)->delete("/admin/pengumuman/{$pengumuman->id_pengumuman}");

        $response->assertRedirect(route('admin.pengumuman.index'));
        $this->assertDatabaseMissing('pengumuman', [
            'id_pengumuman' => $pengumuman->id_pengumuman,
        ]);
    }

    /**
     * Test PBI-19: Siswa hanya dapat melihat pengumuman berstatus tayang dan sasaran sesuai.
     */
    public function test_siswa_only_sees_published_announcements_for_them(): void
    {
        // 1. Pengumuman untuk siswa yang sudah tayang -> HARUS MUNCUL
        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Pengumuman Untuk Siswa',
            'isi'            => 'Isi pengumuman siswa.',
            'tanggal_tayang' => now()->subHour(),
            'peran_sasaran'  => 'siswa',
            'status'         => 'tayang',
        ]);

        // 2. Pengumuman untuk pengajar -> TIDAK BOLEH MUNCUL DI SISWA
        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Pengumuman Rahasia Pengajar',
            'isi'            => 'Isi pengumuman pengajar.',
            'tanggal_tayang' => now()->subHour(),
            'peran_sasaran'  => 'pengajar',
            'status'         => 'tayang',
        ]);

        // 3. Pengumuman draf -> TIDAK BOLEH MUNCUL
        Pengumuman::create([
            'id_pembuat'     => $this->admin->id,
            'judul'          => 'Pengumuman Masih Draf',
            'isi'            => 'Isi draf.',
            'tanggal_tayang' => now()->subHour(),
            'peran_sasaran'  => 'siswa',
            'status'         => 'draf',
        ]);

        $response = $this->actingAs($this->siswa)->get('/siswa/pengumuman');

        $response->assertStatus(200);
        $response->assertSee('Pengumuman Untuk Siswa');
        $response->assertDontSee('Pengumuman Rahasia Pengajar');
        $response->assertDontSee('Pengumuman Masih Draf');
    }
}
