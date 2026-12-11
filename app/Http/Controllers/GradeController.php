<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GradeController extends Controller
{
    public function index()
    {
        $grades = Grade::with('user')->orderByDesc('updated_at')->get();

        return view('pbi.nilai.index', compact('grades'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'activity' => ['required', 'string', 'max:255'],
            'score' => ['required', 'integer', 'min:0', 'max:100'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $user = Auth::user() ?? User::firstOrCreate(
            ['email' => 'demo@belajaryuk.test'],
            ['name' => 'Siswa A', 'password' => bcrypt('password123')]
        );

        Grade::create([
            'user_id' => $user->id,
            'activity' => $validated['activity'],
            'score' => $validated['score'],
            'reason' => $validated['reason'],
        ]);

        return redirect()->route('attendance.index')->with('success', 'Nilai berhasil disimpan.');
    }

    public function update(Request $request, Grade $grade)
    {
        $validated = $request->validate([
            'activity' => ['required', 'string', 'max:255'],
            'score' => ['required', 'integer', 'min:0', 'max:100'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $grade->update($validated);

        return redirect()->route('attendance.index')->with('success', 'Nilai berhasil diperbarui.');
    }

    public function destroy(Grade $grade)
    {
        $grade->delete();

        return redirect()->route('attendance.index')->with('success', 'Nilai berhasil dihapus.');
    }
}
