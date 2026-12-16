<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GradeController extends Controller
{
    public function index()
    {
        $grades = Grade::with('user')->orderByDesc('updated_at')->get();
        $students = User::where('role', 'siswa')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('pbi.nilai.index', compact('grades', 'students'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'siswa')],
            'activity' => ['required', 'string', 'max:255'],
            'score' => ['required', 'integer', 'min:0', 'max:100'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        Grade::create($validated);

        return redirect()->route('attendance.index')->with('success', 'Nilai berhasil disimpan.');
    }

    public function update(Request $request, Grade $grade)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'siswa')],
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
