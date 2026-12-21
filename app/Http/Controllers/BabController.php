<?php

namespace App\Http\Controllers;

use App\Models\Bab;
use Illuminate\Http\RedirectResponse;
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

    public function store(Request $request, ?int $idMapel = null): RedirectResponse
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

        return $this->alihkanSetelahAksiBab($request, $targetMapel, 'Bab berhasil ditambahkan.');
    }

    public function edit(Bab $bab)
    {
        return view('pengajar.konten.bab.edit', compact('bab'));
    }

    public function update(Request $request, Bab $bab): RedirectResponse
    {
        $data = $request->validate([
            'id_mapel' => ['nullable', 'integer', 'min:1'],
            'judul' => ['required', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:1'],
        ]);

        $targetMapel = (int) ($data['id_mapel'] ?? $bab->id_mapel);
        $bab->update([
            'id_mapel' => $targetMapel,
            'judul' => $data['judul'],
            'urutan' => $data['urutan'],
        ]);

        return $this->alihkanSetelahAksiBab($request, $targetMapel, 'Bab berhasil diubah.');
    }

    public function destroy(Request $request, Bab $bab): RedirectResponse
    {
        if ($bab->topik()->exists()) {
            return back()->withErrors(['bab' => 'Bab masih memiliki topik, hapus topiknya terlebih dahulu.']);
        }

        $idMapel = (int) $bab->id_mapel;
        $bab->delete();

        return $this->alihkanSetelahAksiBab($request, $idMapel, 'Bab berhasil dihapus.');
    }

    private function alihkanSetelahAksiBab(Request $request, int $idMapel, string $pesan): RedirectResponse
    {
        $rute = $request->input('_from') === 'index'
            ? redirect()->route('pengajar.konten.index')
            : redirect()->route('pengajar.konten.bab.index', $idMapel);

        return $rute->with('success', $pesan);
    }
}
