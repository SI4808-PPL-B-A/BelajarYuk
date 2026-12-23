<?php

namespace App\Http\Controllers;

use App\Models\BalasanDiskusi;
use App\Models\TopikDiskusi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ForumDiskusiController extends Controller
{
    /**
     * Menampilkan daftar topik diskusi publik (PBI-16).
     */
    public function index(Request $request)
    {
        $query = TopikDiskusi::with(['pembuat', 'balasan'])
            ->orderByDesc('dibuat_pada')
            ->orderByDesc('id_topik_diskusi');

        if ($request->filled('cari')) {
            $kataKunci = $request->cari;
            $query->where(function ($q) use ($kataKunci) {
                $q->where('judul', 'like', "%{$kataKunci}%")
                  ->orWhere('isi', 'like', "%{$kataKunci}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('id_kelas')) {
            $query->where('id_kelas', $request->id_kelas);
        }

        $daftarTopik = $query->get();

        return view('forum.index', compact('daftarTopik'));
    }

    /**
     * Menyimpan topik diskusi baru yang dibuat siswa/pengajar.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:150',
            'isi' => 'required|string',
            'id_kelas' => 'nullable|integer',
        ]);

        $topik = TopikDiskusi::create([
            'id_kelas' => $validated['id_kelas'] ?? null,
            'id_pembuat' => Auth::id(),
            'judul' => $validated['judul'],
            'isi' => $validated['isi'],
            'status' => 'terbuka',
            'dibuat_pada' => now(),
        ]);

        return redirect()->route('forum.show', $topik->id_topik_diskusi)
            ->with('success', 'Topik diskusi berhasil dibuat.');
    }

    /**
     * Menampilkan detail topik diskusi beserta daftar balasannya.
     */
    public function show($id)
    {
        $topik = TopikDiskusi::with(['pembuat', 'balasan.penulis'])
            ->findOrFail($id);

        return view('forum.show', compact('topik'));
    }

    /**
     * Mengubah judul atau isi topik diskusi (oleh pembuat atau pengajar/admin).
     */
    public function update(Request $request, $id)
    {
        $topik = TopikDiskusi::findOrFail($id);
        $user = Auth::user();

        if ($topik->id_pembuat !== $user->id && !in_array($user->role ?? '', ['pengajar', 'admin'])) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah topik ini.');
        }

        $validated = $request->validate([
            'judul' => 'required|string|max:150',
            'isi' => 'required|string',
        ]);

        $topik->update([
            'judul' => $validated['judul'],
            'isi' => $validated['isi'],
        ]);

        return redirect()->route('forum.show', $topik->id_topik_diskusi)
            ->with('success', 'Topik diskusi berhasil diperbarui.');
    }

    /**
     * Mengubah status topik diskusi (terbuka / ditutup).
     */
    public function toggleStatus($id)
    {
        $topik = TopikDiskusi::findOrFail($id);
        $user = Auth::user();

        if ($topik->id_pembuat !== $user->id && !in_array($user->role ?? '', ['pengajar', 'admin'])) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah status topik ini.');
        }

        $statusBaru = $topik->status === 'terbuka' ? 'ditutup' : 'terbuka';
        $topik->update(['status' => $statusBaru]);

        return redirect()->back()
            ->with('success', "Status topik diskusi diubah menjadi {$statusBaru}.");
    }

    /**
     * Menghapus topik diskusi beserta seluruh balasannya (cascade).
     */
    public function destroy(Request $request, $id)
    {
        $topik = TopikDiskusi::findOrFail($id);
        $user = Auth::user();
        $peran = strtolower((string) ($user->peran ?? $user->role ?? ''));

        if ((int) $topik->id_pembuat !== (int) Auth::id() && !in_array($peran, ['pengajar', 'admin'], true)) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus topik ini.');
        }

        BalasanDiskusi::where('id_topik_diskusi', $topik->id_topik_diskusi)->delete();
        $topik->delete();

        if ($request->input('_asal') === 'resource') {
            return redirect('/forum')->with('success', 'Topik diskusi berhasil dihapus.');
        }

        return redirect()->route('forum.index')
            ->with('success', 'Topik diskusi berhasil dihapus.');
    }
    /**
     * Mengirimkan balasan pada topik diskusi yang masih terbuka.
     */
    public function storeBalasan(Request $request, $idTopik)
    {
        $topik = TopikDiskusi::findOrFail($idTopik);

        if (!in_array(strtolower((string) $topik->status), ['terbuka', 'buka'], true)) {
            return redirect()->back()
                ->withErrors(['isi' => 'Topik diskusi ini sudah ditutup dan tidak menerima balasan baru.']);
        }

        $validated = $request->validate([
            'isi' => 'required|string',
        ]);

        BalasanDiskusi::create([
            'id_topik_diskusi' => $topik->id_topik_diskusi,
            'id_penulis' => Auth::id(),
            'isi' => $validated['isi'],
            'diterima_sebagai_jawaban_utama' => false,
            'dibuat_pada' => now(),
        ]);

        if ($request->input('_asal') === 'resource') {
            return redirect()->back()->with('success', 'Balasan berhasil dikirim.');
        }

        return redirect()->route('forum.show', $topik->id_topik_diskusi)
            ->with('success', 'Balasan berhasil dikirim.');
    }

    /**
     * Menandai atau membatalkan satu balasan sebagai Jawaban Utama (hanya 1 jawaban utama per topik).
     */
    public function terimaJawabanUtama(Request $request, $idTopik, $idBalasan)
    {
        $topik = TopikDiskusi::findOrFail($idTopik);
        $balasan = BalasanDiskusi::where('id_topik_diskusi', $topik->id_topik_diskusi)
            ->findOrFail($idBalasan);

        $user = Auth::user();
        $peran = strtolower((string) ($user->peran ?? $user->role ?? ''));
        if ((int) $topik->id_pembuat !== (int) Auth::id() && !in_array($peran, ['pengajar', 'admin'], true)) {
            abort(403, 'Hanya pengajar atau pembuat topik yang dapat menandai jawaban utama.');
        }

        $jadikanUtama = $request->has('diterima_sebagai_jawaban_utama')
            ? $request->boolean('diterima_sebagai_jawaban_utama')
            : true;

        if ($jadikanUtama) {
            BalasanDiskusi::where('id_topik_diskusi', $topik->id_topik_diskusi)
                ->update(['diterima_sebagai_jawaban_utama' => false]);
            $balasan->update(['diterima_sebagai_jawaban_utama' => true]);
            $pesan = 'Balasan berhasil ditandai sebagai jawaban utama.';
        } else {
            $balasan->update(['diterima_sebagai_jawaban_utama' => false]);
            $pesan = 'Status jawaban utama berhasil dibatalkan.';
        }

        if ($request->input('_asal') === 'resource') {
            return redirect()->back()->with('success', $pesan);
        }

        return redirect()->route('forum.show', $topik->id_topik_diskusi)
            ->with('success', $pesan);
    }

    /**
     * Menghapus balasan diskusi.
     */
    public function destroyBalasan(Request $request, $idTopik, $idBalasan)
    {
        $balasan = BalasanDiskusi::where('id_topik_diskusi', $idTopik)
            ->findOrFail($idBalasan);

        $user = Auth::user();
        $peran = strtolower((string) ($user->peran ?? $user->role ?? ''));
        if ((int) $balasan->id_penulis !== (int) Auth::id() && !in_array($peran, ['pengajar', 'admin'], true)) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus balasan ini.');
        }

        $balasan->delete();

        if ($request->input('_asal') === 'resource') {
            return redirect()->back()->with('success', 'Balasan diskusi berhasil dihapus.');
        }

        return redirect()->route('forum.show', $idTopik)
            ->with('success', 'Balasan diskusi berhasil dihapus.');
    }
}
