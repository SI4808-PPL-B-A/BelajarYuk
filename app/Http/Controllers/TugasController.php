<?php

namespace App\Http\Controllers;

use App\Models\Tugas;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                      ->orWhere('id_pengajar', $user->id);
                })
                ->orderBy('created_at', 'desc')
                ->get();

            if ($daftarTugas->isEmpty()) {
                $daftarTugas = Tugas::withCount('pengumpulan')
                    ->orderBy('created_at', 'desc')
                    ->get();
            }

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
        if (!in_array(auth()->user()->role, ['pengajar', 'admin'])) {
            abort(403, 'Hanya pengajar atau admin yang dapat membuat tugas.');
        }

        $validated = $request->validate([
            'judul'       => ['required', 'string', 'max:255'],
            'deskripsi'   => ['nullable', 'string'],
            'kelas'       => ['required', 'string', 'max:50'],
            'batas_waktu' => ['required', 'date'],
            'lampiran'    => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,png,jpg,jpeg,zip,xls,xlsx,ppt,pptx'],
        ], [
            'judul.required'       => 'Judul tugas wajib diisi.',
            'kelas.required'       => 'Kelas penerima wajib dipilih.',
            'batas_waktu.required' => 'Batas waktu tugas wajib ditentukan.',
            'lampiran.max'         => 'Ukuran berkas lampiran maksimal 10MB.',
            'lampiran.mimes'       => 'Format berkas harus berupa PDF, Word, Excel, PPT, Gambar (PNG/JPG), atau ZIP.',
        ]);

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $lampiranPath = $request->file('lampiran')->store('lampiran_tugas', 'public');
        }

        $tugas = Tugas::create([
            'user_id'     => auth()->id(),
            'judul'       => $validated['judul'],
            'deskripsi'   => $validated['deskripsi'] ?? null,
            'lampiran'    => $lampiranPath,
            'kelas'       => $validated['kelas'],
            'batas_waktu' => Carbon::parse($validated['batas_waktu']),
            'status'      => 'aktif',
        ]);

        return redirect()->back()->with('success', "Tugas '{$tugas->judul}' berhasil dibuat! Notifikasi otomatis telah dikirim ke siswa kelas {$tugas->kelas}.");
    }

    /**
     * Mengubah informasi tugas (judul, deskripsi, kelas, lampiran).
     */
    public function update(Request $request, Tugas $tugas)
    {
        $this->authorizeAccess($tugas);

        $validated = $request->validate([
            'judul'     => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'kelas'     => ['required', 'string', 'max:50'],
            'lampiran'  => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,png,jpg,jpeg,zip,xls,xlsx,ppt,pptx'],
        ]);

        $data = [
            'judul'     => $validated['judul'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'kelas'     => $validated['kelas'],
        ];

        if ($request->hasFile('lampiran')) {
            // Hapus file lama jika ada
            if ($tugas->lampiran && Storage::disk('public')->exists($tugas->lampiran)) {
                Storage::disk('public')->delete($tugas->lampiran);
            }
            $data['lampiran'] = $request->file('lampiran')->store('lampiran_tugas', 'public');
        }

        $tugas->update($data);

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
        if ($tugas->lampiran && Storage::disk('public')->exists($tugas->lampiran)) {
            Storage::disk('public')->delete($tugas->lampiran);
        }
        $tugas->delete();

        return redirect()->back()->with('success', "Tugas '{$judul}' berhasil dihapus permanen.");
    }

    private function authorizeAccess(Tugas $tugas): void
    {
        $role = auth()->user()->role;
        if (!in_array($role, ['pengajar', 'admin']) || ($role !== 'admin' && $tugas->user_id !== auth()->id())) {
            abort(403, 'Anda tidak memiliki hak untuk mengelola tugas ini.');
        }
    }
}

