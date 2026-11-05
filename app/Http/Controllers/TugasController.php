<?php

namespace App\Http\Controllers;

use App\Models\Tugas;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TugasController extends Controller
{
    /**
     * Tampilkan daftar tugas untuk pengajar dan siswa.
     */
    public function index()
    {
        $user = auth()->user();

        if ($user->role === 'pengajar' || $user->role === 'admin') {
            $daftarTugas = Tugas::withCount('pengumpulan')
                ->where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get();

            return view('dashboard.pengajar', compact('daftarTugas'));
        }

        // Siswa: melihat tugas yang aktif / untuk kelasnya
        $daftarTugas = Tugas::with('pengajar')
            ->orderBy('batas_waktu', 'asc')
            ->get();

        return view('dashboard.siswa', compact('daftarTugas'));
    }

    /**
     * Membuat tugas baru.
     * Memicu pesan/notifikasi ke siswa.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul'       => ['required', 'string', 'max:255'],
            'deskripsi'   => ['nullable', 'string'],
            'kelas'       => ['required', 'string', 'max:50'],
            'batas_waktu' => ['required', 'date'],
        ], [
            'judul.required'       => 'Judul tugas wajib diisi.',
            'kelas.required'       => 'Kelas penerima wajib dipilih.',
            'batas_waktu.required' => 'Batas waktu tugas wajib ditentukan.',
        ]);

        $tugas = Tugas::create([
            'user_id'     => auth()->id(),
            'judul'       => $validated['judul'],
            'deskripsi'   => $validated['deskripsi'] ?? null,
            'kelas'       => $validated['kelas'],
            'batas_waktu' => Carbon::parse($validated['batas_waktu']),
            'status'      => 'aktif',
        ]);

        return redirect()->back()->with('success', "Tugas '{$tugas->judul}' berhasil dibuat! Notifikasi otomatis telah dikirim ke siswa kelas {$tugas->kelas}.");
    }

    /**
     * Mengubah informasi tugas (judul, deskripsi, kelas).
     */
    public function update(Request $request, Tugas $tugas)
    {
        $this->authorizeAccess($tugas);

        $validated = $request->validate([
            'judul'     => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'kelas'     => ['required', 'string', 'max:50'],
        ]);

        $tugas->update($validated);

        return redirect()->back()->with('success', "Informasi tugas '{$tugas->judul}' berhasil diperbarui.");
    }

    /**
     * Memperpanjang batas waktu tugas.
     */
    public function perpanjang(Request $request, Tugas $tugas)
    {
        $this->authorizeAccess($tugas);

        $validated = $request->validate([
            'batas_waktu' => ['required', 'date'],
        ], [
            'batas_waktu.required' => 'Batas waktu baru wajib diisi.',
        ]);

        $tugas->update([
            'batas_waktu' => Carbon::parse($validated['batas_waktu']),
            'status'      => 'aktif', // jika diperpanjang otomatis diaktifkan kembali
        ]);

        return redirect()->back()->with('success', "Batas waktu tugas '{$tugas->judul}' berhasil diperpanjang hingga " . Carbon::parse($tugas->batas_waktu)->translatedFormat('d M Y H:i') . ".");
    }

    /**
     * Membuka atau menutup tugas.
     */
    public function toggleStatus(Tugas $tugas)
    {
        $this->authorizeAccess($tugas);

        $statusLama = $tugas->status;
        $statusBaru = $statusLama === 'aktif' ? 'ditutup' : 'aktif';

        $tugas->update(['status' => $statusBaru]);

        $pesan = $statusBaru === 'ditutup'
            ? "Tugas '{$tugas->judul}' berhasil ditutup."
            : "Tugas '{$tugas->judul}' berhasil dibuka kembali.";

        return redirect()->back()->with('success', $pesan);
    }

    /**
     * Menghapus tugas.
     * Aturan: Kalau sudah ada pengumpulan, tugas hanya ditutup, tidak dihapus.
     */
    public function destroy(Tugas $tugas)
    {
        $this->authorizeAccess($tugas);

        $jumlahPengumpulan = $tugas->pengumpulan()->count();

        if ($jumlahPengumpulan > 0) {
            $tugas->update(['status' => 'ditutup']);

            return redirect()->back()->with('warning', "Tugas '{$tugas->judul}' tidak dapat dihapus karena sudah ada {$jumlahPengumpulan} pengumpulan siswa. Status tugas otomatis diubah menjadi 'Ditutup'.");
        }

        $judul = $tugas->judul;
        $tugas->delete();

        return redirect()->back()->with('success', "Tugas '{$judul}' berhasil dihapus permanen.");
    }

    private function authorizeAccess(Tugas $tugas): void
    {
        if (auth()->user()->role !== 'admin' && $tugas->user_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak untuk mengelola tugas ini.');
        }
    }
}

