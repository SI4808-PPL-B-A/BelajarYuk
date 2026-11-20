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
        $pengumuman = Pengumuman::latest('tanggal_tayang')->get();
        return view('admin.pengumuman.index', compact('pengumuman'));
    }

    // Menyimpan pengumuman baru (POST)
    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
            'tanggal_tayang' => 'required|date',
            'peran_sasaran' => 'required|string',
        ]);

        Pengumuman::create([
            'id_pembuat' => Auth::id() ?? 1, // Menyesuaikan ID user login atau default admin
            'judul' => $request->judul,
            'isi' => $request->isi,
            'tanggal_tayang' => $request->tanggal_tayang,
            'peran_sasaran' => $request->peran_sasaran,
            'status' => 'tayang',
        ]);

        return redirect()->back()->with('success', 'Pengumuman berhasil dibuat.');
    }

    // Mengubah pengumuman (PUT/PATCH)
    public function update(Request $request, $id)
    {
        $pengumuman = Pengumuman::findOrFail($id);
        
        $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
            'tanggal_tayang' => 'required|date',
            'peran_sasaran' => 'required|string',
        ]);

        $pengumuman->update($request->only(['judul', 'isi', 'tanggal_tayang', 'peran_sasaran', 'status']));

        return redirect()->back()->with('success', 'Pengumuman berhasil diperbarui.');
    }

    // Menghapus pengumuman (DELETE)
    public function destroy($id)
    {
        $pengumuman = Pengumuman::findOrFail($id);
        $pengumuman->delete();

        return redirect()->back()->with('success', 'Pengumuman berhasil dihapus.');
    }

    // Menampilkan pengumuman khusus Siswa
    public function indexSiswa()
    {
        $pengumuman = Pengumuman::where('peran_sasaran', 'Semua')
            ->orWhere('peran_sasaran', 'Siswa')
            ->where('status', 'tayang')
            ->latest('tanggal_tayang')
            ->get();

        return view('siswa.pengumuman.index', compact('pengumuman'));
    }
}