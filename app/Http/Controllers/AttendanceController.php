<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\ProgressNote;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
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
                'user_id' => $grade->user_id,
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
            'description' => 'Riwayat dari alur lama ditampilkan hanya-baca. Catat dan kelola presensi baru pada modul berbasis kelas.',
            'columns' => ['Siswa', 'Pertemuan', 'Status', 'Catatan'],
            'rows' => $absensiRows,
        ];

        $ownerId = Auth::id();
        $catatanRows = ProgressNote::with(['user', 'creator'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($progressNote) => [
                'id' => $progressNote->id,
                'user_id' => $progressNote->user_id,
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
                'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'siswa')],
                'aktivitas' => ['required', 'string', 'max:255'],
                'nilai' => ['required', 'integer', 'min:0', 'max:100'],
                'alasan' => ['required', 'string', 'max:255'],
            ]);

            $payload = [
                'user_id' => $validated['user_id'],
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
                'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'siswa')],
                'catatan' => ['required', 'string', 'max:1000'],
            ]);

            if ($request->filled('attendance_id')) {
                $progressNote = ProgressNote::findOrFail($request->input('attendance_id'));
                abort_if($progressNote->created_by !== Auth::id(), 403);
                $progressNote->update([
                    'user_id' => $validated['user_id'],
                    'note' => $validated['catatan'],
                ]);
                return redirect()->route('attendance.index')->with('success', 'Catatan perkembangan berhasil diperbarui.');
            }

            ProgressNote::create([
                'user_id' => $validated['user_id'],
                'created_by' => Auth::id(),
                'note' => $validated['catatan'],
            ]);

            return redirect()->route('attendance.index')->with('success', 'Catatan perkembangan berhasil disimpan.');
        }

        return redirect()->route('absensi.index')
            ->with('error', 'Pencatatan baru menggunakan modul PBI-14 berbasis kelas. Riwayat lama tidak diubah.');
    }

    public function update(Attendance $attendance)
    {
        return redirect()->route('attendance.index')
            ->with('error', 'Riwayat absensi lama hanya-baca dan tidak diubah.');
    }

    public function destroy(Attendance $attendance)
    {
        return redirect()->route('attendance.index')
            ->with('error', 'Riwayat absensi lama hanya-baca dan tidak dihapus.');
    }
}
