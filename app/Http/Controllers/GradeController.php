<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GradeController extends Controller
{
    public function index(): View
    {
        $grades = Grade::with('user')->orderByDesc('updated_at')->get();
        $students = User::where('role', 'siswa')
            ->orderBy('name')
            ->get(['id', 'name']);
        $recapitulasi = User::query()
            ->where('role', 'siswa')
            ->leftJoin('grades', 'users.id', '=', 'grades.user_id')
            ->select('users.id', 'users.name')
            ->selectRaw('COUNT(grades.id) as total_nilai')
            ->selectRaw('AVG(grades.score) as rata_rata')
            ->groupBy('users.id', 'users.name')
            ->orderBy('users.name')
            ->get();

        return view('pbi.nilai.index', compact('grades', 'students', 'recapitulasi'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->gradeValidationRules());

        Grade::create($validated);

        return $this->redirectAfterMutation($request, 'Nilai berhasil disimpan.');
    }

    public function update(Request $request, Grade $grade)
    {
        $validated = $request->validate($this->gradeValidationRules());

        $grade->update($validated);

        return $this->redirectAfterMutation($request, 'Nilai berhasil diperbarui.');
    }

    public function destroy(Request $request, Grade $grade): RedirectResponse
    {
        $grade->delete();

        return $this->redirectAfterMutation($request, 'Nilai berhasil dihapus.');
    }

    private function gradeValidationRules(): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'siswa')],
            'activity' => ['required', 'string', 'max:255'],
            'score' => ['required', 'integer', 'min:0', 'max:100'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    private function redirectAfterMutation(Request $request, string $message): RedirectResponse
    {
        $route = $request->input('return_to') === 'attendance'
            ? 'attendance.index'
            : 'grades.index';

        return redirect()->route($route)->with('success', $message);
    }
}
