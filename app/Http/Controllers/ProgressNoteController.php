<?php

namespace App\Http\Controllers;

use App\Models\ProgressNote;
use App\Models\ProgressNoteHistory;
use App\Models\User;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProgressNoteController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->noteFilters($request);
        $search = trim($filters['search'] ?? '');
        $selectedStudentId = $filters['user_id'] ?? '';

        $progressNotes = $this->filteredProgressNotes($filters, $request->boolean('follow_up_overdue'))
            ->paginate(25)
            ->withQueryString();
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
            ->selectRaw(
                "COUNT(CASE WHEN follow_up_status = 'menunggu' AND follow_up_at >= ? AND follow_up_at < ? THEN 1 END) as segera",
                [now()->toDateString(), now()->addDays(8)->toDateString()]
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

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->noteFilters($request);
        $rows = $this->filteredProgressNotes($filters, $request->boolean('follow_up_overdue'))
            ->lazy(500)
            ->map(fn (ProgressNote $note) => [
                $note->user?->name ?? 'Siswa',
                $note->note,
                $note->creator?->name ?? 'Pengajar',
                $note->created_at?->format('Y-m-d H:i:s'),
                $note->follow_up_at?->format('Y-m-d'),
                $note->follow_up_status,
            ]);

        return Csv::download('laporan-catatan-perkembangan', [
            'Siswa',
            'Catatan',
            'Pengajar',
            'Tanggal Dicatat',
            'Tanggal Tindak Lanjut',
            'Status Tindak Lanjut',
        ], $rows);
    }

    public function history(Request $request): View
    {
        $filters = $this->historyFilters($request);
        $history = $this->filteredHistory($filters)
            ->paginate(25)
            ->withQueryString();
        $students = User::where('role', 'siswa')->orderBy('name')->get(['id', 'name']);
        $teachers = User::whereIn('role', ['admin', 'pengajar'])->orderBy('name')->get(['id', 'name']);

        return view('pbi.catatan.history', compact('history', 'filters', 'students', 'teachers'));
    }

    public function exportHistory(Request $request): StreamedResponse
    {
        $filters = $this->historyFilters($request);
        $rows = $this->filteredHistory($filters)
            ->lazy(500)
            ->map(fn (ProgressNoteHistory $event) => [
                $event->changed_at?->format('Y-m-d H:i:s'),
                $event->action,
                $event->student_name,
                $event->creator_name,
                $event->changed_by_name,
                $event->before['note'] ?? '',
                $event->after['note'] ?? '',
                $event->before['follow_up_at'] ?? '',
                $event->after['follow_up_at'] ?? '',
                $event->before['follow_up_status'] ?? '',
                $event->after['follow_up_status'] ?? '',
                $event->reason_change,
            ]);

        return Csv::download('riwayat-catatan-perkembangan', [
            'Waktu',
            'Aksi',
            'Siswa',
            'Pembuat Catatan',
            'Pengubah',
            'Catatan Sebelum',
            'Catatan Sesudah',
            'Tenggat Sebelum',
            'Tenggat Sesudah',
            'Status Sebelum',
            'Status Sesudah',
            'Alasan',
        ], $rows);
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

        DB::transaction(function () use ($validated, $followUp): void {
            $progressNote = ProgressNote::create([
                'user_id' => $validated['user_id'],
                'created_by' => Auth::id(),
                'note' => $validated['note'],
                ...$followUp,
            ]);
            $this->recordHistory($progressNote, 'created', null, $this->snapshot($progressNote));
        });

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
            'reason_change' => ['nullable', 'string', 'max:255'],
        ]);
        $followUp = $this->followUpValues($validated, $progressNote);

        DB::transaction(function () use ($progressNote, $validated, $followUp): void {
            $lockedNote = ProgressNote::query()->lockForUpdate()->findOrFail($progressNote->getKey());
            abort_if($lockedNote->created_by !== Auth::id(), 403);
            $before = $this->snapshot($lockedNote);
            $lockedNote->update([
                'user_id' => $validated['user_id'],
                'note' => $validated['note'],
                ...$followUp,
            ]);
            $this->recordHistory(
                $lockedNote,
                'updated',
                $before,
                $this->snapshot($lockedNote),
                $validated['reason_change'] ?? null
            );
        });

        return $this->redirectAfterMutation($request, 'Catatan perkembangan berhasil diperbarui.');
    }

    public function destroy(Request $request, ProgressNote $progressNote): RedirectResponse
    {
        abort_if($progressNote->created_by !== Auth::id(), 403);
        $validated = $request->validate([
            'reason_change' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($progressNote, $validated): void {
            $lockedNote = ProgressNote::query()->lockForUpdate()->findOrFail($progressNote->getKey());
            abort_if($lockedNote->created_by !== Auth::id(), 403);
            $this->recordHistory(
                $lockedNote,
                'deleted',
                $this->snapshot($lockedNote),
                null,
                $validated['reason_change'] ?? null
            );
            $lockedNote->delete();
        });

        return $this->redirectAfterMutation($request, 'Catatan perkembangan berhasil dihapus.');
    }

    public function completeFollowUp(Request $request, ProgressNote $progressNote): RedirectResponse
    {
        abort_if($progressNote->created_by !== Auth::id(), 403);

        DB::transaction(function () use ($progressNote): void {
            $lockedNote = ProgressNote::query()->lockForUpdate()->findOrFail($progressNote->getKey());
            abort_if($lockedNote->created_by !== Auth::id(), 403);

            if ($lockedNote->follow_up_status === 'selesai') {
                return;
            }
            if ($lockedNote->follow_up_status !== 'menunggu' || ! $lockedNote->follow_up_at) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'follow_up_status' => 'Hanya tindak lanjut yang menunggu dan memiliki tanggal yang dapat diselesaikan.',
                ]);
            }

            $before = $this->snapshot($lockedNote);
            $lockedNote->update(['follow_up_status' => 'selesai']);
            $this->recordHistory(
                $lockedNote,
                'follow_up_completed',
                $before,
                $this->snapshot($lockedNote),
                'Tindak lanjut ditandai selesai.'
            );
        });

        return $this->redirectAfterMutation($request, 'Tindak lanjut berhasil ditandai selesai.');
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
                    'follow_up_due',
                ])
            ) : [],
            fn ($value) => $value !== null && $value !== ''
        );

        return redirect()->route($route, $filters)->with('success', $message);
    }

    private function noteFilters(Request $request): array
    {
        return $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'siswa')],
            'search' => ['nullable', 'string', 'max:100'],
            'created_by' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'pengajar')],
            'tanggal_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
            'follow_up_status' => ['nullable', Rule::in(['tidak_perlu', 'menunggu', 'selesai'])],
            'follow_up_overdue' => ['nullable', 'boolean'],
            'follow_up_due' => ['nullable', Rule::in(['soon'])],
        ]);
    }

    private function historyFilters(Request $request): array
    {
        return $request->validate([
            'student_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'siswa')],
            'changed_by' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('role', ['admin', 'pengajar'])],
            'action' => ['nullable', Rule::in(['created', 'updated', 'deleted', 'follow_up_completed'])],
            'tanggal_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
        ]);
    }

    private function filteredHistory(array $filters): Builder
    {
        return ProgressNoteHistory::query()
            ->when(isset($filters['student_id']), fn (Builder $query) => $query->where('student_id', $filters['student_id']))
            ->when(isset($filters['changed_by']), fn (Builder $query) => $query->where('changed_by', $filters['changed_by']))
            ->when(isset($filters['action']), fn (Builder $query) => $query->where('action', $filters['action']))
            ->when(isset($filters['tanggal_dari']), fn (Builder $query) => $query->whereDate('changed_at', '>=', $filters['tanggal_dari']))
            ->when(isset($filters['tanggal_sampai']), fn (Builder $query) => $query->whereDate('changed_at', '<=', $filters['tanggal_sampai']))
            ->orderByDesc('changed_at')
            ->orderByDesc('id');
    }

    private function filteredProgressNotes(array $filters, bool $overdueOnly): Builder
    {
        $query = ProgressNote::with(['user', 'creator'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        if (! empty($filters['created_by'])) {
            $query->where('created_by', $filters['created_by']);
        }
        if (! empty($filters['tanggal_dari'])) {
            $query->whereDate('created_at', '>=', $filters['tanggal_dari']);
        }
        if (! empty($filters['tanggal_sampai'])) {
            $query->whereDate('created_at', '<=', $filters['tanggal_sampai']);
        }
        if (! empty($filters['follow_up_status'])) {
            $query->where('follow_up_status', $filters['follow_up_status']);
        }
        if ($overdueOnly) {
            $query->where('follow_up_status', 'menunggu')
                ->whereDate('follow_up_at', '<', now()->toDateString());
        } elseif (($filters['follow_up_due'] ?? null) === 'soon') {
            $query->where('follow_up_status', 'menunggu')
                ->whereDate('follow_up_at', '>=', now()->toDateString())
                ->whereDate('follow_up_at', '<=', now()->addDays(7)->toDateString());
        }

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('note', 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
            });
        }

        return $query;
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

    private function snapshot(ProgressNote $note): array
    {
        $note->load(['user', 'creator']);

        return [
            'user_id' => $note->user_id,
            'student_name' => $note->user?->name ?? 'Siswa',
            'created_by' => $note->created_by,
            'creator_name' => $note->creator?->name ?? 'Pengajar',
            'note' => $note->note,
            'follow_up_at' => $note->follow_up_at?->format('Y-m-d'),
            'follow_up_status' => $note->follow_up_status,
        ];
    }

    private function recordHistory(
        ProgressNote $note,
        string $action,
        ?array $before,
        ?array $after,
        ?string $reason = null
    ): void {
        $snapshot = $after ?? $before;
        $actor = Auth::user();

        ProgressNoteHistory::create([
            'progress_note_id' => $note->getKey(),
            'student_id' => $snapshot['user_id'],
            'student_name' => $snapshot['student_name'],
            'creator_id' => $snapshot['created_by'],
            'creator_name' => $snapshot['creator_name'],
            'changed_by' => $actor?->getAuthIdentifier(),
            'changed_by_name' => $actor?->name ?? 'Pengajar',
            'action' => $action,
            'before' => $before,
            'after' => $after,
            'reason_change' => $reason,
            'changed_at' => now(),
        ]);
    }
}
