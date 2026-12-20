<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\GradeHistory;
use App\Models\User;
use App\Services\GradeCsvImportService;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GradeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->gradeFilters($request);

        $grades = $this->filteredGrades($filters)
            ->with('user')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();
        $students = User::where('role', 'siswa')
            ->orderBy('name')
            ->get(['id', 'name']);

        $gradesForRecap = $this->filteredGrades($filters)
            ->selectRaw('user_id, COUNT(*) as total_nilai, AVG(score) as rata_rata')
            ->groupBy('user_id');
        $recapitulasi = User::query()
            ->where('role', 'siswa')
            ->leftJoinSub($gradesForRecap, 'grade_recap', 'users.id', '=', 'grade_recap.user_id')
            ->select('users.id', 'users.name', 'grade_recap.rata_rata')
            ->selectRaw('COALESCE(grade_recap.total_nilai, 0) as total_nilai')
            ->when(isset($filters['user_id']), fn ($query) => $query->where('users.id', $filters['user_id']))
            ->orderBy('users.name')
            ->get();
        $history = $this->filteredHistory($filters)
            ->paginate(20, ['*'], 'history_page')
            ->withQueryString();

        return view('pbi.nilai.index', compact('grades', 'students', 'recapitulasi', 'filters', 'history'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->gradeValidationRules());

        DB::transaction(function () use ($validated) {
            $grade = Grade::create($validated);
            $this->recordHistory($grade, 'created', null, $this->snapshot($grade), $validated['reason']);
        });

        return $this->redirectAfterMutation($request, 'Nilai berhasil disimpan.');
    }

    public function update(Request $request, Grade $grade)
    {
        $validated = $request->validate($this->gradeValidationRules());

        DB::transaction(function () use ($grade, $validated) {
            $lockedGrade = Grade::query()->lockForUpdate()->findOrFail($grade->getKey());
            $before = $this->snapshot($lockedGrade);
            $lockedGrade->update($validated);
            $after = $this->snapshot($lockedGrade);
            $this->recordHistory($lockedGrade, 'updated', $before, $after, $validated['reason']);
        });

        return $this->redirectAfterMutation($request, 'Nilai berhasil diperbarui.');
    }

    public function destroy(Request $request, Grade $grade): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);
        DB::transaction(function () use ($grade, $validated) {
            $lockedGrade = Grade::query()->lockForUpdate()->findOrFail($grade->getKey());
            $before = $this->snapshot($lockedGrade);
            $this->recordHistory($lockedGrade, 'deleted', $before, null, $validated['reason']);
            $lockedGrade->delete();
        });

        return $this->redirectAfterMutation($request, 'Nilai berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->gradeFilters($request);
        $grades = $this->filteredGrades($filters)
            ->with('user')
            ->orderBy('id')
            ->lazy(500)
            ->map(fn (Grade $grade) => [
                $grade->user?->name ?? 'Siswa',
                $grade->activity,
                $grade->score,
                $grade->reason,
                $grade->updated_at?->format('Y-m-d H:i:s'),
            ]);

        return Csv::download('laporan-nilai', [
            'Siswa',
            'Aktivitas',
            'Nilai',
            'Alasan',
            'Terakhir Diperbarui',
        ], $grades);
    }

    public function exportHistory(Request $request): StreamedResponse
    {
        $filters = $this->gradeFilters($request);
        $rows = $this->filteredHistory($filters)
            ->lazy(500)
            ->map(fn (GradeHistory $event) => [
                $event->changed_at?->format('Y-m-d H:i:s'),
                $event->action,
                $event->student_before_name,
                $event->student_after_name,
                $event->activity_before,
                $event->activity_after,
                $event->score_before,
                $event->score_after,
                $event->reason_change,
                $event->editor?->name ?? 'Pengajar tidak tersedia',
            ]);

        return Csv::download('riwayat-perubahan-nilai', [
            'Waktu',
            'Aksi',
            'Nama Siswa Sebelum',
            'Nama Siswa Sesudah',
            'Aktivitas Sebelum',
            'Aktivitas Sesudah',
            'Nilai Sebelum',
            'Nilai Sesudah',
            'Alasan',
            'Pengajar',
        ], $rows);
    }

    public function import(Request $request, GradeCsvImportService $importer): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);
        $count = $importer->import($validated['file'], (int) $request->user()->getAuthIdentifier());

        return redirect()->route('grades.index')
            ->with('success', "{$count} nilai berhasil diimpor.");
    }

    public function template(): StreamedResponse
    {
        return Csv::download('template-impor-nilai', [
            'email_siswa',
            'activity',
            'score',
            'reason',
        ], []);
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
        $returnFilters = $request->input('return_filters', []);
        $filters = array_filter(
            is_array($returnFilters) ? array_intersect_key(
                $returnFilters,
                array_flip(['user_id', 'search', 'score_min', 'score_max'])
            ) : [],
            fn ($value) => $value !== null && $value !== ''
        );

        return redirect()->route($route, $filters)->with('success', $message);
    }

    private function filteredGrades(array $filters): Builder
    {
        return Grade::query()
            ->when(isset($filters['user_id']), fn (Builder $query) => $query->where('user_id', $filters['user_id']))
            ->when(isset($filters['search']), function (Builder $query) use ($filters) {
                $search = trim($filters['search']);
                if ($search !== '') {
                    $query->where(function (Builder $query) use ($search) {
                        $query->where('activity', 'like', "%{$search}%")
                            ->orWhereHas('user', fn (Builder $student) => $student->where('name', 'like', "%{$search}%"));
                    });
                }
            })
            ->when(isset($filters['score_min']), fn (Builder $query) => $query->where('score', '>=', $filters['score_min']))
            ->when(isset($filters['score_max']), fn (Builder $query) => $query->where('score', '<=', $filters['score_max']));
    }

    private function filteredHistory(array $filters): Builder
    {
        $query = GradeHistory::with('editor')
            ->when(isset($filters['user_id']), function (Builder $query) use ($filters) {
                $query->where(function (Builder $query) use ($filters) {
                    $query->where('student_before_id', $filters['user_id'])
                        ->orWhere('student_after_id', $filters['user_id']);
                });
            });

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(function (Builder $query) use ($search) {
                foreach ([
                    'student_before_name',
                    'student_after_name',
                    'activity_before',
                    'activity_after',
                ] as $column) {
                    $query->orWhere($column, 'like', "%{$search}%");
                }
            });
        }

        if (isset($filters['score_min']) || isset($filters['score_max'])) {
            $query->where(function (Builder $query) use ($filters) {
                foreach (['score_before', 'score_after'] as $column) {
                    $query->orWhere(function (Builder $snapshot) use ($filters, $column) {
                        if (isset($filters['score_min'])) {
                            $snapshot->where($column, '>=', $filters['score_min']);
                        }
                        if (isset($filters['score_max'])) {
                            $snapshot->where($column, '<=', $filters['score_max']);
                        }
                    });
                }
            });
        }

        return $query->orderByDesc('changed_at')->orderByDesc('id');
    }

    private function gradeFilters(Request $request): array
    {
        $filters = $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'siswa')],
            'search' => ['nullable', 'string', 'max:100'],
            'score_min' => ['nullable', 'integer', 'min:0', 'max:100'],
            'score_max' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);
        if (isset($filters['score_min'], $filters['score_max'])
            && $filters['score_min'] > $filters['score_max']) {
            throw ValidationException::withMessages([
                'score_max' => 'Nilai maksimum harus sama dengan atau lebih besar dari nilai minimum.',
            ]);
        }

        return $filters;
    }

    private function snapshot(Grade $grade): array
    {
        $grade->load('user');

        return [
            'student_id' => $grade->user_id,
            'student_name' => $grade->user?->name,
            'activity' => $grade->activity,
            'score' => $grade->score,
        ];
    }

    private function recordHistory(
        Grade $grade,
        string $action,
        ?array $before,
        ?array $after,
        string $reason
    ): void {
        GradeHistory::create([
            'grade_id' => $grade->getKey(),
            'student_before_id' => $before['student_id'] ?? null,
            'student_before_name' => $before['student_name'] ?? null,
            'student_after_id' => $after['student_id'] ?? null,
            'student_after_name' => $after['student_name'] ?? null,
            'activity_before' => $before['activity'] ?? null,
            'activity_after' => $after['activity'] ?? null,
            'score_before' => $before['score'] ?? null,
            'score_after' => $after['score'] ?? null,
            'reason_change' => $reason,
            'action' => $action,
            'changed_by' => auth()->id(),
            'changed_at' => now(),
        ]);
    }
}
