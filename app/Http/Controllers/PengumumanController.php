<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PengumumanController extends Controller
{
    // Menampilkan daftar pengumuman untuk Admin
    public function indexAdmin(Request $request)
    {
        $query = Pengumuman::latest('tanggal_tayang');

        if ($request->filled('search')) {
            $query->where(function ($builder) use ($request) {
                $builder->where('judul', 'like', '%' . $request->search . '%')
                    ->orWhere('isi', 'like', '%' . $request->search . '%');
            });
        }

        $pengumumanList = $query->paginate(10)->withQueryString();

        return view('admin.pengumuman.index', compact('pengumumanList'));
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

        return redirect()->route('admin.pengumuman.index')->with('success', 'Pengumuman berhasil dibuat.');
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

        return redirect()->route('admin.pengumuman.index')->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:draf,jadwal,tayang,arsip',
        ]);

        $pengumuman = Pengumuman::findOrFail($id);
        $pengumuman->update(['status' => $request->status]);

        return redirect()->route('admin.pengumuman.index')->with('success', 'Status pengumuman berhasil diperbarui.');
    }

    // Menghapus pengumuman (DELETE)
    public function destroy($id)
    {
        $pengumuman = Pengumuman::findOrFail($id);
        $pengumuman->delete();

        return redirect()->route('admin.pengumuman.index')->with('success', 'Pengumuman berhasil dihapus.');
    }

    // Menampilkan pengumuman khusus Siswa
    public function indexPengajar(Request $request)
    {
        $query = Pengumuman::tayang()->untukPeran('pengajar')->latest('tanggal_tayang');

        if ($request->filled('search')) {
            $query->where(function ($builder) use ($request) {
                $builder->where('judul', 'like', '%' . $request->search . '%')
                    ->orWhere('isi', 'like', '%' . $request->search . '%');
            });
        }

        $pengumumanList = $query->paginate(10)->withQueryString();

        return view('pengajar.pengumuman.index', compact('pengumumanList'));
    }

    public function indexSiswa(Request $request)
    {
        $query = Pengumuman::tayang()->untukPeran('siswa')->latest('tanggal_tayang');

        if ($request->filled('search')) {
            $query->where(function ($builder) use ($request) {
                $builder->where('judul', 'like', '%' . $request->search . '%')
                    ->orWhere('isi', 'like', '%' . $request->search . '%');
            });
        }

        $pengumumanList = $query->paginate(10)->withQueryString();

        return view('siswa.pengumuman.index', compact('pengumumanList'));
    }
}