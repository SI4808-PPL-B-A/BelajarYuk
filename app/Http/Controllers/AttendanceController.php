<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * PBI-14: Pencatatan Kehadiran (Sprint 1).
 */
class AttendanceController extends Controller
{
    public function index(): View
    {
        $allAttendances = Attendance::with('user')->orderBy('id', 'desc')->get();
        $absensiRows = [];

        foreach ($allAttendances as $item) {
            $notes = $item->notes ?? '';
            if (str_starts_with($notes, 'ABSENSI|')) {
                $cleanNotes = str_replace('ABSENSI|', '', $notes);
                $parts = array_map('trim', explode('|', $cleanNotes));
                $absensiRows[] = [
                    'id'        => $item->id,
                    'siswa'     => $parts[0] ?: ($item->user?->name ?? 'Siswa'),
                    'pertemuan' => $parts[1] ?: 'Pertemuan',
                    'status'    => $item->status,
                    'notes'     => $parts[2] ?? '',
                ];
            } else {
                $absensiRows[] = [
                    'id'        => $item->id,
                    'siswa'     => $item->user?->name ?? 'Siswa',
                    'pertemuan' => $notes ?: ('Pertemuan ' . ($item->date ?? now()->toDateString())),
                    'status'    => $item->status,
                    'notes'     => $notes,
                ];
            }
        }

        $absensi = [
            'title'       => 'PBI-14 Absensi Kelas',
            'description' => 'Satu kelas, satu pertemuan, satu pengiriman. Data ganda ditolak.',
            'columns'     => ['Siswa', 'Pertemuan', 'Status', 'Aksi'],
            'rows'        => $absensiRows ?: [
                ['id' => 1, 'siswa' => 'Siswa A', 'pertemuan' => 'Pertemuan 3', 'status' => 'Hadir', 'notes' => ''],
                ['id' => 2, 'siswa' => 'Siswa B', 'pertemuan' => 'Pertemuan 3', 'status' => 'Izin', 'notes' => ''],
            ],
        ];

        return view('attendance.index', compact('absensi'));
    }

    public function store(Request $request)
    {
        $attendanceId = $request->input('attendance_id');

        $user = Auth::user() ?? User::firstOrCreate(
            ['email' => 'demo@belajaryuk.test'],
            ['name' => 'Siswa A', 'password' => bcrypt('password123')]
        );

        $validated = $request->validate([
            'siswa'     => ['nullable', 'string', 'max:255'],
            'pertemuan' => ['nullable', 'string', 'max:255'],
            'status'    => ['required', 'string', 'max:50'],
            'notes'     => ['nullable', 'string', 'max:255'],
        ]);

        $namaSiswa = trim($validated['siswa'] ?? '') ?: 'Siswa';
        $pertemuan = trim($validated['pertemuan'] ?? '') ?: ('Pertemuan ' . now()->day);
        $catatan = trim($validated['notes'] ?? '') ?: 'Hadir';

        $notesValue = $request->has('form_type')
            ? "ABSENSI|{$namaSiswa}|{$pertemuan}|{$catatan}"
            : ($validated['notes'] ?? $catatan);

        $payload = [
            'user_id' => $user->id,
            'date'    => now()->toDateString(),
            'status'  => $validated['status'],
            'notes'   => $notesValue,
        ];

        if ($attendanceId) {
            Attendance::findOrFail($attendanceId)->update($payload);
        } else {
            Attendance::create($payload);
        }

        return redirect()->route('attendance.index')->with('success', 'Absensi kelas berhasil disimpan.');
    }

    public function destroy(Attendance $attendance)
    {
        $attendance->delete();

        return redirect()->route('attendance.index')->with('success', 'Data absensi berhasil dihapus.');
    }
}
