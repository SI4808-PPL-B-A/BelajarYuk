<?php

namespace App\Http\Controllers;

use App\Models\ProgressNote;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProgressNoteController extends Controller
{
    public function index()
    {
        $progressNotes = ProgressNote::with(['user', 'creator'])
            ->orderByDesc('created_at')
            ->get();
        $students = User::where('role', 'siswa')
            ->orderBy('name')
            ->get(['id', 'name']);
        $ownerId = Auth::id();

        return view('pbi.catatan.index', compact('progressNotes', 'ownerId', 'students'));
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

        return redirect()->route('attendance.index')->with('success', 'Catatan perkembangan berhasil disimpan.');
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

        return redirect()->route('attendance.index')->with('success', 'Catatan perkembangan berhasil diperbarui.');
    }

    public function destroy(ProgressNote $progressNote)
    {
        abort_if($progressNote->created_by !== Auth::id(), 403);

        $progressNote->delete();

        return redirect()->route('attendance.index')->with('success', 'Catatan perkembangan berhasil dihapus.');
    }
}
