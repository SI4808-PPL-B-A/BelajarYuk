<?php

namespace App\Http\Controllers;

use App\Models\Bab;
use App\Models\Topik;
use Illuminate\Http\Request;

class TopikController extends Controller
{
    public function store(Request $request, Bab $bab)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ]);

        $data['id_bab'] = $bab->id_bab;
        $data['urutan'] ??= ($bab->topik()->max('urutan') ?? 0) + 1;

        Topik::create($data);

        if ($request->input('_from') === 'index') {
            return redirect()->route('pengajar.konten.index')->with('success', 'Topik berhasil ditambahkan.');
        }

        return redirect()->route('pengajar.konten.bab.index', $bab->id_mapel)->with('success', 'Topik berhasil ditambahkan.');
    }

    public function edit(Topik $topik)
    {
        return view('pengajar.konten.topik.edit', compact('topik'));
    }

    public function update(Request $request, Topik $topik)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:1'],
        ]);

        $topik->update($data);

        if ($request->input('_from') === 'index') {
            return redirect()->route('pengajar.konten.index')->with('success', 'Topik berhasil diubah.');
        }

        return redirect()->route('pengajar.konten.bab.index', $topik->bab->id_mapel)->with('success', 'Topik berhasil diubah.');
    }

    public function destroy(Request $request, Topik $topik)
    {
        if ($topik->materi()->exists()) {
            return back()->withErrors(['topik' => 'Topik masih memiliki materi, hapus materinya terlebih dahulu.']);
        }

        $idMapel = $topik->bab->id_mapel;
        $topik->delete();

        if ($request->input('_from') === 'index') {
            return redirect()->route('pengajar.konten.index')->with('success', 'Topik berhasil dihapus.');
        }

        return redirect()->route('pengajar.konten.bab.index', $idMapel)->with('success', 'Topik berhasil dihapus.');
    }
}
