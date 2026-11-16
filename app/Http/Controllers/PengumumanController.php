<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PengumumanController extends Controller
{
    // Menampilkan daftar pengumuman untuk Admin
    public function indexAdmin()
    {
        $pengumumanList = Pengumuman::latest('tanggal_tayang')
            ->paginate(10);

        return view('admin.pengumuman.index', compact('pengumumanList'));
    }

    // Menyimpan pengumuman baru
    public function store(Request $request)
    {
        $data = $request->validate([
            'judul' => 'required|string|max:150',
            'isi' => 'required|string',
            'tanggal_tayang' => 'required|date',
            'peran_sasaran' => 'required|in:semua,siswa,pengajar',
            'status' => 'sometimes|in:draf,jadwal,tayang,arsip',
        ]);

        $data['id_pembuat'] = Auth::id();
        $data['status'] = $data['status'] ?? 'tayang';

        Pengumuman::create($data);

        return redirect()->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil dibuat.');
    }

    // Memperbarui pengumuman
    public function update(Request $request, $id)
    {
        $pengumuman = Pengumuman::findOrFail($id);

        $data = $request->validate([
            'judul' => 'required|string|max:150',
            'isi' => 'required|string',
            'tanggal_tayang' => 'required|date',
            'peran_sasaran' => 'required|in:semua,siswa,pengajar',
            'status' => 'sometimes|in:draf,jadwal,tayang,arsip',
        ]);

        $pengumuman->update($data);

        return redirect()->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil diperbarui.');
    }

    // Memperbarui status pengumuman
    public function updateStatus(Request $request, $id)
    {
        $data = $request->validate([
            'status' => 'required|in:draf,jadwal,tayang,arsip',
        ]);

        $pengumuman = Pengumuman::findOrFail($id);
        $pengumuman->update($data);

        return redirect()->route('admin.pengumuman.index')
            ->with('success', 'Status pengumuman berhasil diperbarui.');
    }

    // Menghapus pengumuman
    public function destroy($id)
    {
        $pengumuman = Pengumuman::findOrFail($id);
        $pengumuman->delete();

        return redirect()->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil dihapus.');
    }

    // Menampilkan pengumuman untuk Siswa
    public function indexSiswa()
    {
        $pengumumanList = Pengumuman::whereIn(
            'peran_sasaran',
            ['semua', 'siswa']
        )
            ->where('status', 'tayang')
            ->where('tanggal_tayang', '<=', now())
            ->latest('tanggal_tayang')
            ->paginate(10);

        return view('siswa.pengumuman.index', compact('pengumumanList'));
    }

    // Menampilkan pengumuman untuk Pengajar
    public function indexPengajar()
    {
        $pengumumanList = Pengumuman::whereIn(
            'peran_sasaran',
            ['semua', 'pengajar']
        )
            ->where('status', 'tayang')
            ->where('tanggal_tayang', '<=', now())
            ->latest('tanggal_tayang')
            ->paginate(10);

        return view('pengajar.pengumuman.index', compact('pengumumanList'));
    }
}
