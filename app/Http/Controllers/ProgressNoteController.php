<?php

namespace App\Http\Controllers;

use App\Models\ProgressNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProgressNoteController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'siswa')],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');
        $selectedStudentId = $filters['user_id'] ?? '';

        $progressNotesQuery = ProgressNote::with(['user', 'creator'])
            ->orderByDesc('created_at');

        if ($selectedStudentId !== '') {
            $progressNotesQuery->where('user_id', $selectedStudentId);
        }

        if ($search !== '') {
            $progressNotesQuery->where(function (Builder $query) use ($search) {
                $query->where('note', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $progressNotes = $progressNotesQuery->get();
        $students = User::where('role', 'siswa')
            ->orderBy('name')
            ->get(['id', 'name']);
        $ownerId = Auth::id();

        return view('pbi.catatan.index', compact(
            'progressNotes',
            'ownerId',
            'students',
            'search',
            'selectedStudentId'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'siswa')],
            'note' => ['required', 'string', 'max:1000'],
        ]);

        ProgressNote::create([
            'user_id' => $validated['user_id'],
            'created_by' => Auth::id(),
            'note' => $validated['note'],
        ]);

        return $this->redirectAfterMutation($request, 'Catatan perkembangan berhasil disimpan.');
    }

    public function update(Request $request, ProgressNote $progressNote)
    {
        abort_if($progressNote->created_by !== Auth::id(), 403);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'siswa')],
            'note' => ['required', 'string', 'max:1000'],
        ]);

        $progressNote->update([
            'user_id' => $validated['user_id'],
            'note' => $validated['note'],
        ]);

        return $this->redirectAfterMutation($request, 'Catatan perkembangan berhasil diperbarui.');
    }

    public function destroy(Request $request, ProgressNote $progressNote): RedirectResponse
    {
        abort_if($progressNote->created_by !== Auth::id(), 403);

        $progressNote->delete();

        return $this->redirectAfterMutation($request, 'Catatan perkembangan berhasil dihapus.');
    }

    private function redirectAfterMutation(Request $request, string $message): RedirectResponse
    {
        $route = $request->input('return_to') === 'attendance'
            ? 'attendance.index'
            : 'progress-notes.index';

        return redirect()->route($route)->with('success', $message);
    }
}
