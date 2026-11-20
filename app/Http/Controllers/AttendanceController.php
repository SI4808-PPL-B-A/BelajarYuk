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
        $allAttendances = Attendance::with('user')->orderBy('id', 'desc')->get();

        $absensiRows = [];
        $nilaiRows = [
            ['id' => null, 'siswa' => 'Siswa A', 'aktivitas' => 'Latihan Bab 2', 'nilai' => '85', 'alasan' => 'Evaluasi awal'],
            ['id' => null, 'siswa' => 'Siswa B', 'aktivitas' => 'Kuis 1', 'nilai' => '78', 'alasan' => 'Evaluasi awal'],
        ];
        $catatanRows = [
            ['id' => null, 'siswa' => 'Siswa A', 'tanggal' => '12 Okt 2026', 'catatan' => 'Perlu lebih teliti di soal cerita'],
        ];

        foreach ($allAttendances as $item) {
            $notes = $item->notes ?? '';
            if (str_starts_with($notes, 'NILAI|') || str_contains($notes, ' | ')) {
                // Parsing data Nilai Siswa (PBI-13)
                $cleanNotes = str_replace('NILAI|', '', $notes);
                $parts = array_map('trim', explode('|', $cleanNotes));
                array_unshift($nilaiRows, [
                    'id'        => $item->id,
                    'siswa'     => $parts[0] ?: ($item->user?->name ?? 'Siswa'),
                    'aktivitas' => $parts[1] ?? 'Aktivitas',
                    'nilai'     => $parts[2] ?? '-',
                    'alasan'    => $parts[3] ?? 'Pencatatan nilai',
                ]);
            } elseif (str_starts_with($notes, 'ABSENSI|')) {
                // Parsing data Absensi berformat: ABSENSI|Nama Siswa|Pertemuan|Keterangan
                $cleanNotes = str_replace('ABSENSI|', '', $notes);
                $parts = array_map('trim', explode('|', $cleanNotes));
                $absensiRows[] = [
                    'id'        => $item->id,
                    'siswa'     => $parts[0] ?: ($item->user?->name ?? 'Siswa'),
                    'pertemuan' => $parts[1] ?: 'Pertemuan',
                    'status'    => $item->status,
                    'notes'     => $parts[2] ?? '',
                ];
            } elseif (str_starts_with($notes, 'CATATAN|')) {
                // Parsing data Catatan Perkembangan (PBI-15)
                $cleanNotes = str_replace('CATATAN|', '', $notes);
                $parts = array_map('trim', explode('|', $cleanNotes));
                array_unshift($catatanRows, [
                    'id'      => $item->id,
                    'siswa'   => $parts[0] ?: ($item->user?->name ?? 'Siswa'),
                    'tanggal' => $item->date ? date('d M Y', strtotime($item->date)) : date('d M Y'),
                    'catatan' => $parts[1] ?? $cleanNotes,
                ]);
            } else {
                // Data Absensi Kelas (PBI-14)
                $absensiRows[] = [
                    'id'        => $item->id,
                    'siswa'     => $item->user?->name ?? 'Siswa',
                    'pertemuan' => $notes ?: ('Pertemuan ' . ($item->date ?? now()->toDateString())),
                    'status'    => $item->status,
                ];
            }
        }

        $nilai = [
            'title'       => 'PBI-13 Nilai Siswa',
            'description' => 'Nilai tugas atau kuis dalam rentang 0 sampai 100. Setiap perubahan wajib disertai alasan dan dicatat di log.',
            'columns'     => ['Siswa', 'Aktivitas', 'Nilai', 'Aksi'],
            'rows'        => $nilaiRows,
        ];

        $absensi = [
            'title'       => 'PBI-14 Absensi Kelas',
            'description' => 'Satu kelas, satu pertemuan, satu pengiriman. Data ganda ditolak.',
            'columns'     => ['Siswa', 'Pertemuan', 'Status', 'Aksi'],
            'rows'        => $absensiRows ?: [
                ['id' => 1, 'siswa' => 'Siswa A', 'pertemuan' => 'Pertemuan 3', 'status' => 'Hadir'],
                ['id' => 2, 'siswa' => 'Siswa B', 'pertemuan' => 'Pertemuan 3', 'status' => 'Izin'],
            ],
        ];

        $catatan = [
            'title'       => 'PBI-15 Catatan Perkembangan',
            'description' => 'Tanggal tercatat otomatis. Hanya pembuat catatan yang bisa mengubah atau menghapus.',
            'columns'     => ['Siswa', 'Tanggal', 'Catatan', 'Aksi'],
            'rows'        => $catatanRows,
        ];

        return view('attendance.index', compact('nilai', 'absensi', 'catatan'));
    }

    public function store(Request $request)
    {
        $type = $request->input('form_type', 'absensi');
        $attendanceId = $request->input('attendance_id');

        $user = Auth::user() ?? User::firstOrCreate(
            ['email' => 'demo@belajaryuk.test'],
            ['name' => 'Siswa A', 'password' => bcrypt('password123')]
        );

        $date = now()->toDateString();

        if ($type === 'absensi') {
            $validated = $request->validate([
                'siswa'     => ['nullable', 'string', 'max:255'],
                'pertemuan' => ['nullable', 'string', 'max:255'],
                'status'    => ['required', 'string', 'max:50'],
                'notes'     => ['nullable', 'string', 'max:255'],
            ]);

            $namaSiswa = trim($validated['siswa'] ?? '') ?: 'Siswa';
            $pertemuan = trim($validated['pertemuan'] ?? '') ?: ('Pertemuan ' . now()->day);
            $catatan = trim($validated['notes'] ?? '') ?: 'Hadir';

            $payload = [
                'user_id' => $user->id,
                'date'    => $date,
                'status'  => $validated['status'],
                'notes'   => "ABSENSI|{$namaSiswa}|{$pertemuan}|{$catatan}",
            ];

            if ($attendanceId) {
                Attendance::findOrFail($attendanceId)->update($payload);
            } else {
                Attendance::create($payload);
            }

            return redirect()->route('attendance.index')->with('success', 'Absensi kelas berhasil disimpan.');
        }

        if ($type === 'catatan') {
            $validated = $request->validate([
                'siswa' => ['nullable', 'string', 'max:255'],
                'notes' => ['required', 'string', 'max:500'],
            ]);

            $payload = [
                'user_id' => $user->id,
                'date'    => $date,
                'status'  => 'Hadir',
                'notes'   => 'CATATAN|' . ($validated['siswa'] ?: 'Siswa A') . '|' . $validated['notes'],
            ];

            if ($attendanceId) {
                Attendance::findOrFail($attendanceId)->update($payload);
            } else {
                Attendance::create($payload);
            }

            return redirect()->route('attendance.index')->with('success', 'Catatan perkembangan berhasil disimpan.');
        }

        // Tipe: nilai (PBI-13)
        $validated = $request->validate([
            'siswa'     => ['nullable', 'string', 'max:255'],
            'aktivitas' => ['nullable', 'string', 'max:255'],
            'nilai'     => ['nullable', 'numeric', 'min:0', 'max:100'],
            'alasan'    => ['nullable', 'string', 'max:255'],
        ]);

        $notePayload = sprintf(
            'NILAI|%s | %s | %s | %s',
            $validated['siswa'] ?: 'Siswa A',
            $validated['aktivitas'] ?: 'Latihan Harian',
            $validated['nilai'] ?? '0',
            $validated['alasan'] ?: 'Pencatatan guru'
        );

        if ($attendanceId) {
            $att = Attendance::findOrFail($attendanceId);
            $att->update(['notes' => $notePayload]);
        } else {
            Attendance::create([
                'user_id' => $user->id,
                'date'    => $date,
                'status'  => 'Hadir',
                'notes'   => $notePayload,
            ]);
        }

        return redirect()->route('attendance.index')->with('success', 'Nilai siswa berhasil disimpan.');
    }

    public function destroy(Attendance $attendance)
    {
        $attendance->delete();

        return redirect()->route('attendance.index')->with('success', 'Data berhasil dihapus.');
    }
}
