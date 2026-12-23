<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\ProgressNote;
use App\Models\User;
use Tests\TestCase;

class AttendancePageTest extends TestCase
{
    protected User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create(['role' => 'pengajar']);
        $this->actingAs($this->teacher);
    }

    public function test_attendance_page_loads(): void
    {
        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('Absensi Kelas');
    }

    public function test_grade_and_progress_note_forms_offer_student_selection(): void
    {
        User::factory()->create([
            'name' => 'Siswa Target',
            'role' => 'siswa',
        ]);

        $this->get('/attendance')
            ->assertOk()
            ->assertSee('name="user_id"', false)
            ->assertSee('Siswa Target');

        $this->get('/nilai')
            ->assertOk()
            ->assertSee('name="user_id"', false)
            ->assertSee('Siswa Target');

        $this->get('/catatan')
            ->assertOk()
            ->assertSee('name="user_id"', false)
            ->assertSee('Siswa Target');
    }

    public function test_legacy_attendance_notes_remain_readable(): void
    {
        $student = User::factory()->create(['role' => 'siswa']);
        Attendance::create([
            'user_id' => $student->id,
            'date' => now()->toDateString(),
            'status' => 'Hadir',
            'notes' => 'ABSENSI|Siswa Lama|Pertemuan 8|Masuk tepat waktu',
        ]);

        $this->get('/attendance')
            ->assertOk()
            ->assertSee('Siswa Lama')
            ->assertSee('Pertemuan 8')
            ->assertSee('Masuk tepat waktu');
    }

    public function test_guests_cannot_access_pbi_crud_routes(): void
    {
        $student = User::factory()->create(['role' => 'siswa']);
        $attendance = Attendance::create([
            'user_id' => $student->id,
            'date' => now()->toDateString(),
            'status' => 'Hadir',
        ]);
        $grade = Grade::create([
            'user_id' => $student->id,
            'activity' => 'Kuis',
            'score' => 80,
            'reason' => 'Penilaian',
        ]);
        $progressNote = ProgressNote::create([
            'user_id' => $student->id,
            'created_by' => $this->teacher->id,
            'note' => 'Catatan',
        ]);

        auth()->logout();

        foreach ($this->crudRoutes($attendance, $grade, $progressNote) as [$method, $uri]) {
            $this->call($method, $uri)->assertRedirect(route('login'));
        }
    }

    public function test_students_cannot_access_pbi_crud_routes(): void
    {
        $student = User::factory()->create(['role' => 'siswa']);
        $attendance = Attendance::create([
            'user_id' => $student->id,
            'date' => now()->toDateString(),
            'status' => 'Hadir',
        ]);
        $grade = Grade::create([
            'user_id' => $student->id,
            'activity' => 'Kuis',
            'score' => 80,
            'reason' => 'Penilaian',
        ]);
        $progressNote = ProgressNote::create([
            'user_id' => $student->id,
            'created_by' => $this->teacher->id,
            'note' => 'Catatan',
        ]);

        $this->actingAs($student);

        foreach ($this->crudRoutes($attendance, $grade, $progressNote) as [$method, $uri]) {
            $this->call($method, $uri)->assertForbidden();
        }
    }

    private function crudRoutes(Attendance $attendance, Grade $grade, ProgressNote $progressNote): array
    {
        return [
            ['GET', '/attendance'],
            ['POST', '/attendance/store'],
            ['PUT', '/attendance/' . $attendance->id],
            ['DELETE', '/attendance/' . $attendance->id],
            ['GET', '/nilai'],
            ['POST', '/nilai'],
            ['PUT', '/nilai/' . $grade->id],
            ['DELETE', '/nilai/' . $grade->id],
            ['GET', '/catatan'],
            ['GET', '/catatan/riwayat'],
            ['GET', '/catatan/riwayat/ekspor'],
            ['POST', '/catatan'],
            ['PATCH', '/catatan/' . $progressNote->id . '/tindak-lanjut/selesai'],
            ['PUT', '/catatan/' . $progressNote->id],
            ['DELETE', '/catatan/' . $progressNote->id],
        ];
    }

    public function test_legacy_attendance_is_read_only_and_links_to_class_based_module(): void
    {
        $student = User::factory()->create(['role' => 'siswa']);
        $legacy = Attendance::create([
            'user_id' => $student->id,
            'date' => now()->toDateString(),
            'status' => 'Hadir',
            'notes' => 'ABSENSI|Siswa Lama|Pertemuan 3|Masuk tepat waktu',
        ]);

        $this->get('/attendance')
            ->assertOk()
            ->assertSee(route('absensi.index'))
            ->assertDontSee('data-form="absensi"', false)
            ->assertDontSee('class="action open-edit"', false);

        $this->post('/attendance/store', [
            'siswa' => 'Siswa Baru',
            'pertemuan' => 'Pertemuan 4',
            'status' => 'Hadir',
        ])->assertRedirect(route('absensi.index'))
            ->assertSessionHas('error');

        $this->put('/attendance/'.$legacy->id, [
            'pertemuan' => 'Pertemuan Revisi',
            'status' => 'Izin',
        ])->assertRedirect(route('attendance.index'))
            ->assertSessionHas('error');

        $this->delete('/attendance/'.$legacy->id)
            ->assertRedirect(route('attendance.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('attendances', [
            'id' => $legacy->id,
            'status' => 'Hadir',
            'notes' => 'ABSENSI|Siswa Lama|Pertemuan 3|Masuk tepat waktu',
        ]);
        $this->assertDatabaseMissing('users', ['name' => 'Siswa Baru']);
    }

    public function test_grade_can_be_submitted_and_deleted(): void
    {
        $student = User::factory()->create(['role' => 'siswa']);

        $this->get('/attendance')
            ->assertOk()
            ->assertSee('name="return_to" value="attendance"', false);

        $response = $this->post('/nilai', [
            'user_id' => $student->id,
            'activity' => 'Kuis 2',
            'score' => 92,
            'reason' => 'Nilai awal hasil koreksi.',
            'return_to' => 'attendance',
        ]);

        $response->assertRedirect('/attendance');
        $this->assertDatabaseHas('grades', [
            'user_id' => $student->id,
            'activity' => 'Kuis 2',
            'score' => 92,
            'reason' => 'Nilai awal hasil koreksi.',
        ]);

        $grade = \App\Models\Grade::where('activity', 'Kuis 2')->firstOrFail();

        $updateResponse = $this->put('/nilai/' . $grade->id, [
            'user_id' => $student->id,
            'activity' => 'Kuis 2 Revisi',
            'score' => 95,
            'reason' => 'Koreksi ulang jawaban.',
            'return_to' => 'attendance',
        ]);
        $updateResponse->assertRedirect('/attendance');
        $this->assertDatabaseHas('grades', [
            'id' => $grade->id,
            'user_id' => $student->id,
            'activity' => 'Kuis 2 Revisi',
            'score' => 95,
        ]);

        $deleteResponse = $this->delete('/nilai/' . $grade->id, [
            'return_to' => 'attendance',
            'reason' => 'Nilai tercatat ganda.',
        ]);
        $deleteResponse->assertRedirect('/attendance');
        $this->assertDatabaseMissing('grades', ['id' => $grade->id]);
    }

    public function test_invalid_grade_submission_reopens_modal_and_shows_validation_error(): void
    {
        $student = User::factory()->create(['role' => 'siswa']);

        $this->from('/attendance')
            ->post('/nilai', [
                'form_type' => 'nilai',
                'attendance_id' => '',
                'return_to' => 'attendance',
                'user_id' => $student->id,
                'activity' => 'Kuis revisi',
                'score' => 101,
                'reason' => 'Koreksi nilai.',
            ])
            ->assertRedirect('/attendance')
            ->assertSessionHasErrors(['score']);

        $this->get('/attendance')
            ->assertOk()
            ->assertSee('score tidak boleh lebih besar dari 100.')
            ->assertSee("openForm('nilai', {", false)
            ->assertSee('aktivitas: "Kuis revisi"', false)
            ->assertSee('nilai: 101', false)
            ->assertSee('alasan: "Koreksi nilai."', false);
    }

    public function test_progress_note_can_be_submitted_and_deleted(): void
    {
        $student = User::factory()->create(['role' => 'siswa']);

        $this->get('/attendance')
            ->assertOk()
            ->assertSee('name="return_to" value="attendance"', false);

        $response = $this->post('/catatan', [
            'user_id' => $student->id,
            'note' => 'Sudah lebih percaya diri saat presentasi.',
            'return_to' => 'attendance',
        ]);

        $response->assertRedirect('/attendance');
        $this->assertDatabaseHas('progress_notes', [
            'user_id' => $student->id,
            'created_by' => $this->teacher->id,
            'note' => 'Sudah lebih percaya diri saat presentasi.',
        ]);

        $note = \App\Models\ProgressNote::where('note', 'Sudah lebih percaya diri saat presentasi.')->firstOrFail();

        $updateResponse = $this->put('/catatan/' . $note->id, [
            'user_id' => $student->id,
            'note' => 'Sudah lebih percaya diri dan aktif bertanya.',
            'return_to' => 'attendance',
        ]);
        $updateResponse->assertRedirect('/attendance');
        $this->assertDatabaseHas('progress_notes', [
            'id' => $note->id,
            'user_id' => $student->id,
            'note' => 'Sudah lebih percaya diri dan aktif bertanya.',
        ]);

        $deleteResponse = $this->delete('/catatan/' . $note->id, [
            'return_to' => 'attendance',
        ]);
        $deleteResponse->assertRedirect('/attendance');
        $this->assertDatabaseMissing('progress_notes', ['id' => $note->id]);
    }

    public function test_invalid_progress_note_submission_reopens_modal_and_shows_validation_error(): void
    {
        $this->from('/attendance')
            ->post('/catatan', [
                'form_type' => 'catatan',
                'attendance_id' => '',
                'return_to' => 'attendance',
                'user_id' => $this->teacher->id,
                'note' => 'Catatan tetap tersimpan saat validasi gagal.',
            ])
            ->assertRedirect('/attendance')
            ->assertSessionHasErrors(['user_id']);

        $this->get('/attendance')
            ->assertOk()
            ->assertSee('user id yang dipilih tidak ditemukan.')
            ->assertSee("openForm('catatan', {", false)
            ->assertSee('catatan: "Catatan tetap tersimpan saat validasi gagal."', false);
    }

    public function test_grades_and_progress_notes_reject_non_student_targets(): void
    {
        $this->post('/nilai', [
            'activity' => 'Kuis 2',
            'score' => 92,
            'reason' => 'Nilai awal',
        ])->assertSessionHasErrors('user_id');

        $this->post('/nilai', [
            'user_id' => $this->teacher->id,
            'activity' => 'Kuis 2',
            'score' => 92,
            'reason' => 'Nilai awal',
        ])->assertSessionHasErrors('user_id');

        $this->post('/catatan', [
            'note' => 'Catatan tanpa siswa target.',
        ])->assertSessionHasErrors('user_id');

        $this->post('/catatan', [
            'user_id' => $this->teacher->id,
            'note' => 'Catatan untuk akun pengajar tidak valid.',
        ])->assertSessionHasErrors('user_id');

        $this->post('/attendance/store', [
            'form_type' => 'nilai',
            'aktivitas' => 'Latihan Bab 2',
            'nilai' => 88,
            'alasan' => 'Penilaian awal',
        ])->assertSessionHasErrors('user_id');

        $this->post('/attendance/store', [
            'form_type' => 'catatan',
            'catatan' => 'Catatan tanpa siswa target.',
        ])->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('grades', 0);
        $this->assertDatabaseCount('progress_notes', 0);
        $this->assertDatabaseMissing('users', ['email' => 'demo@belajaryuk.test']);
    }

    public function test_combined_grade_and_note_forms_save_to_the_selected_student(): void
    {
        $student = User::factory()->create(['role' => 'siswa']);

        $this->post('/attendance/store', [
            'form_type' => 'nilai',
            'user_id' => $student->id,
            'aktivitas' => 'Latihan Bab 2',
            'nilai' => 88,
            'alasan' => 'Penilaian awal',
        ])->assertRedirect('/attendance');

        $this->assertDatabaseHas('grades', [
            'user_id' => $student->id,
            'activity' => 'Latihan Bab 2',
            'score' => 88,
        ]);

        $this->post('/attendance/store', [
            'form_type' => 'catatan',
            'user_id' => $student->id,
            'catatan' => 'Sudah aktif bertanya.',
        ])->assertRedirect('/attendance');

        $this->assertDatabaseHas('progress_notes', [
            'user_id' => $student->id,
            'created_by' => $this->teacher->id,
            'note' => 'Sudah aktif bertanya.',
        ]);
    }

}
