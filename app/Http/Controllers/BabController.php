<?php

namespace App\Http\Controllers;

use App\Models\Bab;
use Illuminate\Http\Request;

class BabController extends Controller
{
    public function index(int $idMapel)
    {
        $daftarBab = Bab::where('id_mapel', $idMapel)
            ->with('topik')
            ->orderBy('urutan')
            ->get();

        return view('pengajar.konten.bab.index', compact('idMapel', 'daftarBab'));
    }

    public function store(Request $request, ?int $idMapel = null)
    {
        $data = $request->validate([
            'id_mapel' => $idMapel ? ['nullable', 'integer', 'min:1'] : ['required', 'integer', 'min:1'],
            'judul' => ['required', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ]);

        $targetMapel = $idMapel ?? (int) $data['id_mapel'];
        $data['id_mapel'] = $targetMapel;
        $data['urutan'] ??= (Bab::where('id_mapel', $targetMapel)->max('urutan') ?? 0) + 1;

        Bab::create($data);

        if ($request->input('_from') === 'index') {
            return redirect()->route('pengajar.konten.index')->with('success', 'Bab berhasil ditambahkan.');
        }

        return redirect()->route('pengajar.konten.bab.index', $targetMapel)->with('success', 'Bab berhasil ditambahkan.');
    }

    public function edit(Bab $bab)
    {
        return view('pengajar.konten.bab.edit', compact('bab'));
    }

    public function update(Request $request, Bab $bab)
    {
        $data = $request->validate([
            'id_mapel' => ['nullable', 'integer', 'min:1'],
            'judul' => ['required', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:1'],
        ]);

        $bab->update([
            'id_mapel' => $data['id_mapel'] ?? $bab->id_mapel,
            'judul' => $data['judul'],
            'urutan' => $data['urutan'],
        ]);

        if ($request->input('_from') === 'index') {
            return redirect()->route('pengajar.konten.index')->with('success', 'Bab berhasil diubah.');
        }

        return redirect()->route('pengajar.konten.bab.index', $bab->id_mapel)->with('success', 'Bab berhasil diubah.');
    }

    public function destroy(Request $request, Bab $bab)
    {
        if ($bab->topik()->exists()) {
            return back()->withErrors(['bab' => 'Bab masih memiliki topik, hapus topiknya terlebih dahulu.']);
        }

        $idMapel = $bab->id_mapel;
        $bab->delete();

        if ($request->input('_from') === 'index') {
            return redirect()->route('pengajar.konten.index')->with('success', 'Bab berhasil dihapus.');
        }

        return redirect()->route('pengajar.konten.bab.index', $idMapel)->with('success', 'Bab berhasil dihapus.');
    }
}
