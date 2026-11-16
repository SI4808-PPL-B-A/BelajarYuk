<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ManajemenTiaraTest extends TestCase {
 use RefreshDatabase;
 public function test_siswa_dilarang_mengakses_manajemen_pengguna():void { $u=User::factory()->create(['role'=>'siswa']);$this->actingAs($u)->get('/admin/pengguna/siswa')->assertForbidden(); }
 public function test_admin_dapat_menambah_dan_melihat_siswa():void {$admin=User::factory()->create(['role'=>'admin']);$this->actingAs($admin)->post('/admin/pengguna/siswa',['name'=>'Siswa Uji','email'=>'siswa-uji@example.test','password'=>'password123','password_confirmation'=>'password123','nis'=>'12345'])->assertRedirect();$this->assertDatabaseHas('siswa',['nis'=>'12345']);$this->get('/admin/pengguna/siswa')->assertOk()->assertSee('Siswa Uji');}
 public function test_admin_dapat_menambah_pengajar():void {$admin=User::factory()->create(['role'=>'admin']);$this->actingAs($admin)->post('/admin/pengguna/pengajar',['name'=>'Pengajar Uji','email'=>'guru-uji@example.test','password'=>'password123','password_confirmation'=>'password123','nidn'=>'NIDN123'])->assertRedirect();$this->assertDatabaseHas('pengajar',['nidn'=>'NIDN123']);}
}
