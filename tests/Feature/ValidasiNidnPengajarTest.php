<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidasiNidnPengajarTest extends TestCase
{
    use RefreshDatabase;

    private function dataPengajar(string $nidn): array
    {
        return [
            'nama' => 'Pengajar Pengujian BA-11',
            'email' => 'pengajar.ba11@example.com',
            'password' => 'Password123',
            'nidn' => $nidn,
            'pendidikan_terakhir' => 'S1 Pendidikan Matematika',
            'biografi' => 'Data pengujian validasi NIDN.',
        ];
    }

    public function test_nidn_12_digit_dapat_diterima(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.pengguna.pengajar.store'),
            $this->dataPengajar('199805120099')
        );

        $response->assertRedirect(
            route('admin.pengguna.index')
        );

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pengajar', [
            'nidn' => '199805120099',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'pengajar.ba11@example.com',
            'role' => 'pengajar',
        ]);
    }

    public function test_nidn_kurang_dari_12_digit_ditolak(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.pengguna.pengajar.store'),
            $this->dataPengajar('12345678901')
        );

        $response->assertSessionHasErrors('nidn');

        $this->assertDatabaseMissing('pengajar', [
            'nidn' => '12345678901',
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'pengajar.ba11@example.com',
        ]);
    }

    public function test_nidn_lebih_dari_12_digit_ditolak(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.pengguna.pengajar.store'),
            $this->dataPengajar('1234567890123')
        );

        $response->assertSessionHasErrors('nidn');

        $this->assertDatabaseMissing('pengajar', [
            'nidn' => '1234567890123',
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'pengajar.ba11@example.com',
        ]);
    }

    public function test_nidn_mengandung_huruf_ditolak(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.pengguna.pengajar.store'),
            $this->dataPengajar('12345678901A')
        );

        $response->assertSessionHasErrors('nidn');

        $this->assertDatabaseMissing('pengajar', [
            'nidn' => '12345678901A',
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'pengajar.ba11@example.com',
        ]);
    }
}