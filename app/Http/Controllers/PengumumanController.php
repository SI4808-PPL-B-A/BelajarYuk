<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PengumumanController extends Controller
{
    /**
     * Menampilkan daftar pengumuman untuk Admin (PBI-19).
     */
    public function indexAdmin(Request $request)
    {
        $query = Pengumuman::with('pembuat')->latest('created_at');

        // Filter status jika ada
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter peran sasaran jika ada
        if ($request->filled('sasaran')) {
            $query->where('peran_sasaran', $request->sasaran);
        }

        // Pencarian judul jika ada
        if ($request->filled('search')) {
            $query->where('judul', 'like', '%' . $request->search . '%');
        }

        $pengumumanList = $query->paginate(10)->withQueryString();

        return view('admin.pengumuman.index', compact('pengumumanList'));
    }

    /**
     * Menyimpan pengumuman baru oleh Admin (POST).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul'          => ['required', 'string', 'max:150'],
            'isi'            => ['required', 'string'],
            'tanggal_tayang' => ['required', 'date'],
            'peran_sasaran'  => ['required', 'in:semua,siswa,pengajar'],
            'status'         => ['nullable', 'in:draf,jadwal,tayang,arsip'],
        ], [
            'judul.required'          => 'Judul pengumuman wajib diisi.',
            'judul.max'               => 'Judul maksimal 150 karakter.',
            'isi.required'            => 'Isi pengumuman tidak boleh kosong.',
            'tanggal_tayang.required' => 'Tanggal publikasi wajib ditentukan.',
            'peran_sasaran.required'  => 'Peran sasaran wajib dipilih.',
            'peran_sasaran.in'        => 'Pilihan sasaran tidak valid.',
        ]);

        // Jika status tidak dipilih eksplisit, tentukan berdasarkan tanggal publikasi
        $status = $validated['status'] ?? null;
        if (! $status) {
            $status = strtotime($validated['tanggal_tayang']) > time() ? 'jadwal' : 'tayang';
        }

        Pengumuman::create([
            'id_pembuat'     => Auth::id(),
            'judul'          => $validated['judul'],
            'isi'            => $validated['isi'],
            'tanggal_tayang' => $validated['tanggal_tayang'],
            'peran_sasaran'  => $validated['peran_sasaran'],
            'status'         => $status,
        ]);

        return redirect()->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman baru berhasil dipublikasikan!');
    }

    /**
     * Memperbarui informasi pengumuman oleh Admin (PUT).
     */
    public function update(Request $request, $id)
    {
        $pengumuman = Pengumuman::findOrFail($id);

        $validated = $request->validate([
            'judul'          => ['required', 'string', 'max:150'],
            'isi'            => ['required', 'string'],
            'tanggal_tayang' => ['required', 'date'],
            'peran_sasaran'  => ['required', 'in:semua,siswa,pengajar'],
            'status'         => ['required', 'in:draf,jadwal,tayang,arsip'],
        ], [
            'judul.required'          => 'Judul pengumuman wajib diisi.',
            'isi.required'            => 'Isi pengumuman tidak boleh kosong.',
            'tanggal_tayang.required' => 'Tanggal publikasi wajib ditentukan.',
        ]);

        $pengumuman->update($validated);

        return redirect()->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil diperbarui.');
    }

    /**
     * Mengubah status pengumuman (PATCH) - misal: Tarik, Tayangkan, atau Arsipkan.
     */
    public function updateStatus(Request $request, $id)
    {
        $pengumuman = Pengumuman::findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'in:draf,jadwal,tayang,arsip'],
        ]);

        $pengumuman->update([
            'status' => $validated['status'],
        ]);

        return redirect()->route('admin.pengumuman.index')
            ->with('success', "Status pengumuman diubah menjadi: {$validated['status']}.");
    }

    /**
     * Menghapus pengumuman (DELETE).
     */
    public function destroy($id)
    {
        $pengumuman = Pengumuman::findOrFail($id);
        $pengumuman->delete();

        return redirect()->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil dihapus.');
    }

    /**
     * Menampilkan pengumuman untuk Siswa (Hanya yang ditujukan ke siswa/semua dan sudah tayang).
     */
    public function indexSiswa(Request $request)
    {
        $query = Pengumuman::with('pembuat')
            ->tayang()
            ->untukPeran('siswa')
            ->latest('tanggal_tayang');

        if ($request->filled('search')) {
            $query->where('judul', 'like', '%' . $request->search . '%');
        }

        $pengumumanList = $query->paginate(6)->withQueryString();

        return view('siswa.pengumuman.index', compact('pengumumanList'));
    }

    /**
     * Menampilkan pengumuman untuk Pengajar (Hanya yang ditujukan ke pengajar/semua dan sudah tayang).
     */
    public function indexPengajar(Request $request)
    {
        $query = Pengumuman::with('pembuat')
            ->tayang()
            ->untukPeran('pengajar')
            ->latest('tanggal_tayang');

        if ($request->filled('search')) {
            $query->where('judul', 'like', '%' . $request->search . '%');
        }

        $pengumumanList = $query->paginate(6)->withQueryString();

        return view('pengajar.pengumuman.index', compact('pengumumanList'));
    }
}
