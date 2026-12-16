<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\ProgressNote;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(): View
    {
        $students = User::where('role', 'siswa')
            ->orderBy('name')
            ->get(['id', 'name']);

        $nilaiRows = Grade::with('user')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn ($grade) => [
                'id' => $grade->id,
                'siswa' => $grade->user?->name ?? 'Siswa',
                'aktivitas' => $grade->activity,
                'nilai' => $grade->score,
                'alasan' => $grade->reason,
            ])
            ->toArray();

        $nilai = [
            'title' => 'PBI-13 Nilai Siswa',
            'description' => 'Nilai tugas atau kuis dalam rentang 0 sampai 100. Setiap perubahan wajib disertai alasan.',
            'columns' => ['Siswa', 'Aktivitas', 'Nilai', 'Aksi'],
            'rows' => $nilaiRows,
        ];

        $absensiRows = Attendance::with('user')
            ->orderByDesc('date')
            ->get()
            ->map(function ($attendance) {
                $notes = (string) ($attendance->notes ?? '');
                $legacyParts = str_starts_with($notes, 'ABSENSI|')
                    ? array_map('trim', explode('|', substr($notes, strlen('ABSENSI|'))))
                    : [];

                return [
                    'id' => $attendance->id,
                    'user_id' => $attendance->user_id,
                    'siswa' => ($legacyParts[0] ?? '') ?: ($attendance->user?->name ?? 'Siswa'),
                    'pertemuan' => ($legacyParts[1] ?? '') ?: ($notes ?: 'Pertemuan'),
                    'status' => $attendance->status,
                    'notes' => $legacyParts[2] ?? $notes,
                ];
            })
            ->toArray();

        $absensi = [
            'title' => 'PBI-14 Absensi Kelas',
            'description' => 'Satu kelas, satu pertemuan, satu pengiriman. Data ganda ditolak.',
            'columns' => ['Siswa', 'Pertemuan', 'Status', 'Aksi'],
            'rows' => $absensiRows,
        ];

        $ownerId = Auth::id() ?? User::where('email', 'demo@belajaryuk.test')->value('id');
        $catatanRows = ProgressNote::with(['user', 'creator'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($progressNote) => [
                'id' => $progressNote->id,
                'siswa' => $progressNote->user?->name ?? 'Siswa',
                'tanggal' => $progressNote->created_at->format('d M Y'),
                'catatan' => $progressNote->note,
                'created_by' => $progressNote->created_by,
            ])
            ->toArray();

        $catatan = [
            'title' => 'PBI-15 Catatan Perkembangan',
            'description' => 'Tanggal tercatat otomatis. Hanya pembuat catatan yang bisa mengubah atau menghapus.',
            'columns' => ['Siswa', 'Tanggal', 'Catatan', 'Aksi'],
            'rows' => $catatanRows,
        ];

        return view('attendance.index', compact('nilai', 'absensi', 'catatan', 'ownerId', 'students'));
    }

    public function store(Request $request)
    {
        $type = $request->input('form_type', 'absensi');

        if ($type === 'nilai') {
            $validated = $request->validate([
                'aktivitas' => ['required', 'string', 'max:255'],
                'nilai' => ['required', 'integer', 'min:0', 'max:100'],
                'alasan' => ['required', 'string', 'max:255'],
            ]);

            $user = Auth::user() ?? User::firstOrCreate(
                ['email' => 'demo@belajaryuk.test'],
                ['name' => 'Siswa A', 'password' => bcrypt('password123')]
            );

            $payload = [
                'user_id' => $user->id,
                'activity' => $validated['aktivitas'],
                'score' => $validated['nilai'],
                'reason' => $validated['alasan'],
            ];

            if ($request->filled('attendance_id')) {
                Grade::findOrFail($request->input('attendance_id'))->update($payload);
                return redirect()->route('attendance.index')->with('success', 'Nilai berhasil diperbarui.');
            }

            Grade::create($payload);
            return redirect()->route('attendance.index')->with('success', 'Nilai berhasil disimpan.');
        }

        if ($type === 'catatan') {
            $validated = $request->validate([
                'catatan' => ['required', 'string', 'max:1000'],
            ]);

            $user = Auth::user() ?? User::firstOrCreate(
                ['email' => 'demo@belajaryuk.test'],
                ['name' => 'Siswa A', 'password' => bcrypt('password123')]
            );

            if ($request->filled('attendance_id')) {
                $progressNote = ProgressNote::findOrFail($request->input('attendance_id'));
                $ownerId = Auth::id() ?? User::where('email', 'demo@belajaryuk.test')->value('id');
                abort_if($progressNote->created_by !== $ownerId, 403);
                $progressNote->update(['note' => $validated['catatan']]);
                return redirect()->route('attendance.index')->with('success', 'Catatan perkembangan berhasil diperbarui.');
            }

            ProgressNote::create([
                'user_id' => $user->id,
                'created_by' => $user->id,
                'note' => $validated['catatan'],
            ]);

            return redirect()->route('attendance.index')->with('success', 'Catatan perkembangan berhasil disimpan.');
        }

        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'siswa' => ['nullable', 'string', 'max:255'],
            'pertemuan' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:Hadir,Izin,Sakit,Alpha'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        if (isset($validated['user_id'])) {
            $user = User::findOrFail($validated['user_id']);
        } elseif (!empty($validated['siswa'])) {
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '.', trim($validated['siswa'])));
            $email = ($slug ?: 'siswa') . '@belajaryuk.test';
            $user = User::firstOrCreate(
                ['email' => $email],
                ['name' => trim($validated['siswa']), 'password' => bcrypt('password123'), 'role' => 'siswa']
            );
        } else {
            $user = Auth::user() ?? User::firstOrCreate(
                ['email' => 'demo@belajaryuk.test'],
                ['name' => 'Siswa A', 'password' => bcrypt('password123'), 'role' => 'siswa']
            );
        }

        $date = now()->toDateString();
        $attendanceId = $request->input('attendance_id');

        if ($attendanceId) {
            $attendance = Attendance::findOrFail($attendanceId);
            $attendance->update([
                'user_id' => $user->id,
                'date' => $date,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?: $validated['pertemuan'],
            ]);

            return redirect()->route('attendance.index')->with('success', 'Absensi berhasil diperbarui.');
        }

        $existingAttendance = Attendance::where('user_id', $user->id)
            ->where('date', $date)
            ->exists();

        if ($existingAttendance) {
            return redirect()->route('attendance.index')
                ->with('error', 'Absensi untuk siswa dan pertemuan hari ini sudah ada.');
        }

        Attendance::create([
            'user_id' => $user->id,
            'date' => $date,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?: $validated['pertemuan'],
        ]);

        return redirect()->route('attendance.index')->with('success', 'Absensi berhasil disimpan.');
    }

    public function update(Request $request, Attendance $attendance)
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'siswa' => ['nullable', 'string', 'max:255'],
            'pertemuan' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:Hadir,Izin,Sakit,Alpha'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $attendance->update([
            'user_id' => isset($validated['user_id'])
                ? $validated['user_id']
                : $attendance->user_id,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?: $validated['pertemuan'],
        ]);

        return redirect()->route('attendance.index')->with('success', 'Absensi berhasil diperbarui.');
    }

    public function destroy(Attendance $attendance)
    {
        $attendance->delete();

        return redirect()->route('attendance.index')->with('success', 'Absensi berhasil dihapus.');
    }
}
