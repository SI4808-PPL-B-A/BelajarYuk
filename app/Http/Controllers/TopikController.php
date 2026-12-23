<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveTopikRequest;
use App\Models\Bab;
use App\Models\Topik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class TopikController extends Controller
{
    public function store(Request $request, Bab $bab): RedirectResponse
    {
        $data = SaveTopikRequest::validasiTambah($request);

        $data['id_bab'] = $bab->id_bab;
        $data['urutan'] ??= ($bab->topik()->max('urutan') ?? 0) + 1;

        Topik::create($data);

        return $this->kembaliSetelahAksiTopik($request, (int) $bab->id_mapel, 'Topik berhasil ditambahkan.');
    }

    public function edit(Topik $topik)
    {
        return view('pengajar.konten.topik.edit', compact('topik'));
    }

    public function update(Request $request, Topik $topik): RedirectResponse
    {
        $data = SaveTopikRequest::validasiUbah($request);

        $topik->update($data);

        return $this->kembaliSetelahAksiTopik($request, (int) $topik->idMapel(), 'Topik berhasil diubah.');
    }

    public function destroy(Request $request, Topik $topik): RedirectResponse
    {
        if ($topik->materi()->exists()) {
            return back()->withErrors(['topik' => 'Topik masih memiliki materi, hapus materinya terlebih dahulu.']);
        }

        if (Schema::hasTable('soal') && $topik->soal()->exists()) {
            return back()->withErrors(['topik' => 'Topik masih tertaut dengan butir soal pada bank soal, lepaskan atau hapus soalnya terlebih dahulu.']);
        }

        $idMapel = (int) $topik->idMapel();
        $topik->delete();

        return $this->kembaliSetelahAksiTopik($request, $idMapel, 'Topik berhasil dihapus.');
    }

    private function kembaliSetelahAksiTopik(Request $request, int $idMapel, string $pesan): RedirectResponse
    {
        if ($request->input('_from') === 'index') {
            return redirect()->route('pengajar.konten.index')->with('success', $pesan);
        }

        return redirect()->route('pengajar.konten.bab.index', $idMapel)->with('success', $pesan);
    }
}
