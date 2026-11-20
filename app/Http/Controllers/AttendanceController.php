<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(): View
    {
        $absensiRows = Attendance::with('user')
            ->orderByDesc('date')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'siswa' => $item->user?->name ?? 'Siswa',
                    'pertemuan' => $item->notes ?? 'Pertemuan ' . now()->day,
                    'status' => $item->status,
                ];
            })
            ->toArray();

        $nilai = [
            'title' => 'PBI-13 Nilai Siswa',
            'description' => 'Nilai tugas atau kuis dalam rentang 0 sampai 100. Setiap perubahan wajib disertai alasan dan dicatat di log.',
            'columns' => ['Siswa', 'Aktivitas', 'Nilai', 'Aksi'],
            'rows' => [
                ['Siswa A', 'Latihan Bab 2', '85', 'Ubah | Hapus'],
                ['Siswa B', 'Kuis 1', '78', 'Ubah | Hapus'],
            ],
        ];

        $absensi = [
            'title' => 'PBI-14 Absensi Kelas',
            'description' => 'Satu kelas, satu pertemuan, satu pengiriman. Data ganda ditolak.',
            'columns' => ['Siswa', 'Pertemuan', 'Status', 'Aksi'],
            'rows' => $absensiRows ?: [
                ['id' => 1, 'siswa' => 'Siswa A', 'pertemuan' => 'Pertemuan 3', 'status' => 'Hadir'],
                ['id' => 2, 'siswa' => 'Siswa B', 'pertemuan' => 'Pertemuan 3', 'status' => 'Izin'],
            ],
        ];

        $catatan = [
            'title' => 'PBI-15 Catatan Perkembangan',
            'description' => 'Tanggal tercatat otomatis. Hanya pembuat catatan yang bisa mengubah atau menghapus.',
            'columns' => ['Siswa', 'Tanggal', 'Catatan', 'Aksi'],
            'rows' => [
                ['Siswa A', '12 Okt 2026', 'Perlu lebih teliti di soal cerita', 'Ubah | Hapus'],
            ],
        ];

        return view('attendance.index', compact('nilai', 'absensi', 'catatan'));
    }

    public function store(Request $request)
    {
        $type = $request->input('form_type', 'absensi');
        $attendanceId = $request->input('attendance_id');

        $user = Auth::user() ?? User::firstOrCreate(
            ['email' => 'demo@belajaryuk.test'],
            [
                'name' => 'Siswa A',
                'password' => bcrypt('password123'),
            ]
        );

        $date = now()->toDateString();

        if ($type === 'absensi') {
            $validated = $request->validate([
                'siswa' => ['nullable', 'string', 'max:255'],
                'pertemuan' => ['nullable', 'string', 'max:255'],
                'status' => ['required', 'string', 'max:50'],
                'notes' => ['nullable', 'string', 'max:255'],
            ]);

            $payload = [
                'user_id' => $user->id,
                'date' => $date,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? ($validated['pertemuan'] ?? null),
            ];

            if ($attendanceId) {
                $attendance = Attendance::findOrFail($attendanceId);
                $attendance->update($payload);
            } else {
                Attendance::create($payload);
            }

            return redirect()->route('attendance.index')->with('success', 'Absensi berhasil disimpan.');
        }

        $validated = $request->validate([
            'siswa' => ['nullable', 'string', 'max:255'],
            'aktivitas' => ['nullable', 'string', 'max:255'],
            'nilai' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ]);

        $attendance = $attendanceId ? Attendance::findOrFail($attendanceId) : Attendance::firstOrCreate(
            ['user_id' => $user->id, 'date' => $date],
            ['status' => 'Hadir']
        );

        $attendance->notes = trim(
            sprintf(
                '%s | %s | %s | %s',
                $validated['siswa'] ?? 'Siswa',
                $validated['aktivitas'] ?? 'Aktivitas',
                $validated['nilai'] ?? '-',
                $validated['alasan'] ?? 'Tanpa alasan'
            )
        );

        $attendance->save();

        return redirect()->route('attendance.index')->with('success', 'Nilai berhasil disimpan.');
    }

    public function destroy(Attendance $attendance)
    {
        $attendance->delete();

        return redirect()->route('attendance.index')->with('success', 'Absensi berhasil dihapus.');
    }
}
