<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Attendance;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $today = Carbon::today()->toDateString();
        
        $todayAttendance = Attendance::where('user_id', $user->id)
            ->where('date', $today)
            ->first();

        $history = Attendance::where('user_id', $user->id)
            ->orderBy('date', 'desc')
            ->paginate(10);

        return view('attendance.index', compact('todayAttendance', 'history'));
    }

    public function clockIn(Request $request)
    {
        $user = auth()->user();
        $today = Carbon::today()->toDateString();
        $now = Carbon::now()->toTimeString();

        $attendance = Attendance::firstOrCreate(
            ['user_id' => $user->id, 'date' => $today],
            ['status' => 'Hadir']
        );

        if ($attendance->clock_in) {
            return back()->with('error', 'Anda sudah melakukan Check-In hari ini.');
        }

        $attendance->update([
            'clock_in' => $now,
            'status' => 'Hadir'
        ]);

        return back()->with('success', 'Berhasil Check-In pada pukul ' . $now);
    }

    public function clockOut(Request $request)
    {
        $user = auth()->user();
        $today = Carbon::today()->toDateString();
        $now = Carbon::now()->toTimeString();

        $attendance = Attendance::where('user_id', $user->id)
            ->where('date', $today)
            ->first();

        if (!$attendance || !$attendance->clock_in) {
            return back()->with('error', 'Anda belum melakukan Check-In hari ini.');
        }

        if ($attendance->clock_out) {
            return back()->with('error', 'Anda sudah melakukan Check-Out hari ini.');
        }

        $attendance->update([
            'clock_out' => $now
        ]);

        return back()->with('success', 'Berhasil Check-Out pada pukul ' . $now);
    }
}