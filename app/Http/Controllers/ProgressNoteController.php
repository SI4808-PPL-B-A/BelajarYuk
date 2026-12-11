<?php

namespace App\Http\Controllers;

use App\Models\ProgressNote;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProgressNoteController extends Controller
{
    public function index()
    {
        $progressNotes = ProgressNote::with(['user', 'creator'])
            ->orderByDesc('created_at')
            ->get();

        $ownerId = Auth::id() ?? User::where('email', 'demo@belajaryuk.test')->value('id');

        return view('pbi.catatan.index', compact('progressNotes', 'ownerId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
        ]);

        $user = Auth::user() ?? User::firstOrCreate(
            ['email' => 'demo@belajaryuk.test'],
            ['name' => 'Siswa A', 'password' => bcrypt('password123')]
        );

        ProgressNote::create([
            'user_id' => $user->id,
            'created_by' => $user->id,
            'note' => $validated['note'],
        ]);

        return redirect()->route('attendance.index')->with('success', 'Catatan perkembangan berhasil disimpan.');
    }

    public function update(Request $request, ProgressNote $progressNote)
    {
        $ownerId = Auth::id() ?? User::where('email', 'demo@belajaryuk.test')->value('id');
        abort_if($progressNote->created_by !== $ownerId, 403);

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
        ]);

        $progressNote->update($validated);

        return redirect()->route('attendance.index')->with('success', 'Catatan perkembangan berhasil diperbarui.');
    }

    public function destroy(ProgressNote $progressNote)
    {
        $ownerId = Auth::id() ?? User::where('email', 'demo@belajaryuk.test')->value('id');
        abort_if($progressNote->created_by !== $ownerId, 403);

        $progressNote->delete();

        return redirect()->route('attendance.index')->with('success', 'Catatan perkembangan berhasil dihapus.');
    }
}
