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
            'created_by' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'pengajar')],
            'tanggal_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
            'follow_up_status' => ['nullable', Rule::in(['tidak_perlu', 'menunggu', 'selesai'])],
            'follow_up_overdue' => ['nullable', 'boolean'],
        ]);
        $search = trim($filters['search'] ?? '');
        $selectedStudentId = $filters['user_id'] ?? '';

        $progressNotesQuery = ProgressNote::with(['user', 'creator'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($selectedStudentId !== '') {
            $progressNotesQuery->where('user_id', $selectedStudentId);
        }

        if (! empty($filters['created_by'])) {
            $progressNotesQuery->where('created_by', $filters['created_by']);
        }
        if (! empty($filters['tanggal_dari'])) {
            $progressNotesQuery->whereDate('created_at', '>=', $filters['tanggal_dari']);
        }
        if (! empty($filters['tanggal_sampai'])) {
            $progressNotesQuery->whereDate('created_at', '<=', $filters['tanggal_sampai']);
        }
        if (! empty($filters['follow_up_status'])) {
            $progressNotesQuery->where('follow_up_status', $filters['follow_up_status']);
        }
        if ($request->boolean('follow_up_overdue')) {
            $progressNotesQuery->where('follow_up_status', 'menunggu')
                ->whereDate('follow_up_at', '<', now()->toDateString());
        }

        if ($search !== '') {
            $progressNotesQuery->where(function (Builder $query) use ($search) {
                $query->where('note', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $progressNotes = $progressNotesQuery->paginate(25)->withQueryString();
        $students = User::where('role', 'siswa')
            ->orderBy('name')
            ->get(['id', 'name']);
        $teachers = User::where('role', 'pengajar')
            ->orderBy('name')
            ->get(['id', 'name']);
        $followUpSummary = ProgressNote::query()
            ->selectRaw("COUNT(CASE WHEN follow_up_status = 'menunggu' THEN 1 END) as menunggu")
            ->selectRaw(
                "COUNT(CASE WHEN follow_up_status = 'menunggu' AND follow_up_at < ? THEN 1 END) as terlambat",
                [now()->toDateString()]
            )
            ->first();
        $ownerId = Auth::id();

        return view('pbi.catatan.index', compact(
            'progressNotes',
            'ownerId',
            'students',
            'teachers',
            'search',
            'selectedStudentId',
            'filters',
            'followUpSummary'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'siswa')],
            'note' => ['required', 'string', 'max:1000'],
            'follow_up_at' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'follow_up_status' => ['sometimes', 'nullable', Rule::in(['tidak_perlu', 'menunggu', 'selesai'])],
        ]);
        $followUp = $this->followUpValues($validated);

        ProgressNote::create([
            'user_id' => $validated['user_id'],
            'created_by' => Auth::id(),
            'note' => $validated['note'],
            ...$followUp,
        ]);

        return $this->redirectAfterMutation($request, 'Catatan perkembangan berhasil disimpan.');
    }

    public function update(Request $request, ProgressNote $progressNote)
    {
        abort_if($progressNote->created_by !== Auth::id(), 403);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'siswa')],
            'note' => ['required', 'string', 'max:1000'],
            'follow_up_at' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'follow_up_status' => ['sometimes', 'nullable', Rule::in(['tidak_perlu', 'menunggu', 'selesai'])],
        ]);
        $followUp = $this->followUpValues($validated, $progressNote);

        $progressNote->update([
            'user_id' => $validated['user_id'],
            'note' => $validated['note'],
            ...$followUp,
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
        $returnFilters = $request->input('return_filters', []);
        $filters = array_filter(
            is_array($returnFilters) ? array_intersect_key(
                $returnFilters,
                array_flip([
                    'user_id',
                    'search',
                    'created_by',
                    'tanggal_dari',
                    'tanggal_sampai',
                    'follow_up_status',
                    'follow_up_overdue',
                ])
            ) : [],
            fn ($value) => $value !== null && $value !== ''
        );

        return redirect()->route($route, $filters)->with('success', $message);
    }

    private function followUpValues(array $validated, ?ProgressNote $note = null): array
    {
        $followUpAt = array_key_exists('follow_up_at', $validated)
            ? $validated['follow_up_at']
            : $note?->follow_up_at?->format('Y-m-d');
        $followUpStatus = array_key_exists('follow_up_status', $validated)
            ? ($validated['follow_up_status'] ?: null)
            : $note?->follow_up_status;

        if ($followUpAt && ! $followUpStatus) {
            $followUpStatus = 'menunggu';
        } elseif (! $followUpAt && ! $followUpStatus) {
            $followUpStatus = 'tidak_perlu';
        }

        if (($followUpStatus === 'menunggu' || $followUpStatus === 'selesai') && ! $followUpAt) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'follow_up_at' => 'Tanggal tindak lanjut wajib diisi untuk status ini.',
            ]);
        }
        if ($followUpStatus === 'tidak_perlu' && $followUpAt) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'follow_up_at' => 'Hapus tanggal tindak lanjut atau ubah statusnya.',
            ]);
        }

        return [
            'follow_up_at' => $followUpAt,
            'follow_up_status' => $followUpStatus,
        ];
    }
}
