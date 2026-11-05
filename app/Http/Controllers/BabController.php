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

        return view('bab.index', compact('idMapel', 'daftarBab'));
    }

    public function store(Request $request, int $idMapel)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ]);

        $data['id_mapel'] = $idMapel;
        $data['urutan'] ??= (Bab::where('id_mapel', $idMapel)->max('urutan') ?? 0) + 1;

        Bab::create($data);

        return redirect()->route('konten.bab.index', $idMapel)->with('status', 'Bab berhasil ditambahkan.');
    }

    public function edit(Bab $bab)
    {
        return view('bab.edit', compact('bab'));
    }

    public function update(Request $request, Bab $bab)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:1'],
        ]);

        $bab->update($data);

        return redirect()->route('konten.bab.index', $bab->id_mapel)->with('status', 'Bab berhasil diubah.');
    }

    public function destroy(Bab $bab)
    {
        if ($bab->topik()->exists()) {
            return back()->withErrors(['bab' => 'Bab masih memiliki topik, hapus topiknya terlebih dahulu.']);
        }

        $bab->delete();

        return redirect()->route('konten.bab.index', $bab->id_mapel)->with('status', 'Bab berhasil dihapus.');
    }
}

