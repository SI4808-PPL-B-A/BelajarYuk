<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendancePageTest extends TestCase
{
    use RefreshDatabase;
    public function test_attendance_page_loads(): void
    {
        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('PBI-14');
    }

    public function test_attendance_can_be_submitted_to_database(): void
    {
        $response = $this->post('/attendance/store', [
            'siswa' => 'Siswa A',
            'pertemuan' => 'Pertemuan 3',
            'status' => 'Hadir',
            'notes' => 'Masuk tepat waktu',
        ]);

        $response->assertRedirect('/attendance');
        $this->assertDatabaseHas('attendances', [
            'status' => 'Hadir',
            'notes' => 'Masuk tepat waktu',
        ]);
    }

    public function test_attendance_can_be_updated_and_deleted(): void
    {
        $user = \App\Models\User::factory()->create([
            'email' => 'testuser@example.com',
        ]);

        $attendance = \App\Models\Attendance::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'status' => 'Hadir',
            'notes' => 'Awal',
        ]);

        $response = $this->post('/attendance/store', [
            'attendance_id' => $attendance->id,
            'siswa' => 'Siswa A',
            'pertemuan' => 'Pertemuan 4',
            'status' => 'Izin',
            'notes' => 'Acara keluarga',
        ]);

        $response->assertRedirect('/attendance');
        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'Izin',
            'notes' => 'Acara keluarga',
        ]);

        $deleteResponse = $this->delete('/attendance/' . $attendance->id);
        $deleteResponse->assertRedirect('/attendance');
        $this->assertDatabaseMissing('attendances', [
            'id' => $attendance->id,
        ]);
    }
}
