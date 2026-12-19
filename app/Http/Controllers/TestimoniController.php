<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Models\Testimoni;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TestimoniController extends Controller
{
    /**
     * Memastikan pengguna yang login memiliki entri sinkron pada tabel pengguna
     * agar foreign key testimoni.id_pengguna selalu terpenuhi.
     */
    private function resolvePenggunaId($user): int
    {
        if ($user instanceof Pengguna) {
            return (int) $user->id_pengguna;
        }

        $pengguna = Pengguna::firstOrCreate(
            ['email' => $user->email],
            [
                'nama'        => $user->name ?? 'Pengguna',
                'kata_sandi'  => $user->password ?? bcrypt('password'),
                'peran'       => $user->role ?? 'siswa',
                'dibuat_pada' => now(),
            ]
        );

        return (int) $pengguna->id_pengguna;
    }

    /**
     * Menampilkan daftar moderasi testimoni untuk Admin (GET /admin/testimoni).
     */
    public function indexAdmin(Request $request)
    {
        $query = Testimoni::with('pengguna')->orderByDesc('id_testimoni');

        if ($request->filled('status')) {
            $query->status((string) $request->status);
        }

        if ($request->filled('rating')) {
            $query->rating($request->rating);
        }

        if ($request->filled('q')) {
            $kataKunci = trim((string) $request->q);
            $query->where(function ($q) use ($kataKunci) {
                $q->where('ulasan', 'like', "%{$kataKunci}%")
                    ->orWhereHas('pengguna', function ($pq) use ($kataKunci) {
                        $pq->where('nama', 'like', "%{$kataKunci}%");
                    });
            });
        }

        $testimoniList = $query->paginate(10)->withQueryString();

        $statistik = [
            'total'       => Testimoni::count(),
            'menunggu'    => Testimoni::where('status_moderasi', 'menunggu')->count(),
            'disetujui'   => Testimoni::where('status_moderasi', 'disetujui')->count(),
            'ditolak'     => Testimoni::where('status_moderasi', 'ditolak')->count(),
            'rata_rating' => round((float) (Testimoni::disetujui()->avg('rating') ?? 0), 1),
        ];

        return view('admin.testimoni.index', compact('testimoniList', 'statistik'));
    }

    /**
     * Memoderasi status testimoni oleh Admin (PATCH /admin/testimoni/{testimoni}/moderasi).
     */
    public function moderate(Request $request, Testimoni $testimoni)
    {
        $validated = $request->validate([
            'status_moderasi' => ['required', 'in:menunggu,disetujui,ditolak'],
        ], [
            'status_moderasi.required' => 'Status moderasi wajib dipilih.',
            'status_moderasi.in'       => 'Status moderasi harus menunggu, disetujui, atau ditolak.',
        ]);

        $testimoni->update([
            'status_moderasi' => $validated['status_moderasi'],
            'tayang_pada'     => $validated['status_moderasi'] === 'disetujui' ? now() : null,
        ]);

        return redirect()->route('admin.testimoni.index')
            ->with('success', "Status testimoni berhasil diubah menjadi {$validated['status_moderasi']}.");
    }

    /**
     * Menghapus testimoni oleh Admin (DELETE /admin/testimoni/{testimoni}).
     */
    public function destroyAdmin(Testimoni $testimoni)
    {
        $testimoni->delete();

        return redirect()->route('admin.testimoni.index')
            ->with('success', 'Testimoni berhasil dihapus.');
    }

    /**
     * Menampilkan halaman testimoni & form ulasan untuk Siswa (GET /siswa/testimoni).
     */
    public function indexSiswa(Request $request)
    {
        $idPengguna = $this->resolvePenggunaId(Auth::user());

        $testimoniSaya = Testimoni::where('id_pengguna', $idPengguna)
            ->orderByDesc('id_testimoni')
            ->get();

        $queryPublik = Testimoni::with('pengguna')
            ->disetujui()
            ->orderByDesc('tayang_pada')
            ->orderByDesc('id_testimoni');

        if ($request->filled('rating')) {
            $queryPublik->rating($request->rating);
        }

        $testimoniPublik = $queryPublik->paginate(9)->withQueryString();
        $rataRating = round((float) (Testimoni::disetujui()->avg('rating') ?? 0), 1);
        $totalDisetujui = Testimoni::disetujui()->count();
        $role = 'siswa';

        return view('testimoni.index', compact(
            'testimoniSaya',
            'testimoniPublik',
            'rataRating',
            'totalDisetujui',
            'role'
        ));
    }

    /**
     * Menyimpan testimoni baru dari Siswa dengan status awal menunggu moderasi (POST).
     */
    public function storeSiswa(Request $request)
    {
        $validated = $request->validate([
            'ulasan' => ['required', 'string', 'min:10', 'max:1000'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
        ], [
            'ulasan.required' => 'Ulasan testimoni wajib diisi.',
            'ulasan.min'      => 'Ulasan minimal terdiri dari 10 karakter.',
            'ulasan.max'      => 'Ulasan maksimal 1000 karakter.',
            'rating.required' => 'Rating wajib dipilih (1 sampai 5).',
            'rating.integer'  => 'Rating harus berupa angka bulat.',
            'rating.min'      => 'Rating minimal bernilai 1.',
            'rating.max'      => 'Rating maksimal bernilai 5.',
        ]);

        $idPengguna = $this->resolvePenggunaId(Auth::user());

        Testimoni::create([
            'id_pengguna'     => $idPengguna,
            'ulasan'          => $validated['ulasan'],
            'rating'          => (int) $validated['rating'],
            'status_moderasi' => 'menunggu',
            'tayang_pada'     => null,
        ]);

        return redirect()->route('siswa.testimoni.index')
            ->with('success', 'Testimoni berhasil dikirim dan sedang menunggu moderasi admin.');
    }

    /**
     * Memperbarui testimoni milik siswa sendiri (PUT). Status kembali menunggu moderasi.
     */
    public function updateSiswa(Request $request, Testimoni $testimoni)
    {
        $idPengguna = $this->resolvePenggunaId(Auth::user());
        abort_if((int) $testimoni->id_pengguna !== $idPengguna, 403, 'Anda tidak berhak mengubah testimoni pengguna lain.');

        $validated = $request->validate([
            'ulasan' => ['required', 'string', 'min:10', 'max:1000'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
        ], [
            'ulasan.required' => 'Ulasan testimoni wajib diisi.',
            'ulasan.min'      => 'Ulasan minimal terdiri dari 10 karakter.',
            'rating.required' => 'Rating wajib dipilih (1 sampai 5).',
            'rating.min'      => 'Rating minimal bernilai 1.',
            'rating.max'      => 'Rating maksimal bernilai 5.',
        ]);

        $testimoni->update([
            'ulasan'          => $validated['ulasan'],
            'rating'          => (int) $validated['rating'],
            'status_moderasi' => 'menunggu',
            'tayang_pada'     => null,
        ]);

        return redirect()->route('siswa.testimoni.index')
            ->with('success', 'Testimoni berhasil diperbarui dan menunggu moderasi ulang.');
    }

    /**
     * Menghapus testimoni milik siswa sendiri (DELETE).
     */
    public function destroySiswa(Testimoni $testimoni)
    {
        $idPengguna = $this->resolvePenggunaId(Auth::user());
        abort_if((int) $testimoni->id_pengguna !== $idPengguna, 403, 'Anda tidak berhak menghapus testimoni pengguna lain.');

        $testimoni->delete();

        return redirect()->route('siswa.testimoni.index')
            ->with('success', 'Testimoni Anda berhasil dihapus.');
    }

    /**
     * Menampilkan daftar testimoni terpublikasi untuk Pengajar (GET /pengajar/testimoni).
     */
    public function indexPengajar(Request $request)
    {
        $queryPublik = Testimoni::with('pengguna')
            ->disetujui()
            ->orderByDesc('tayang_pada')
            ->orderByDesc('id_testimoni');

        if ($request->filled('rating')) {
            $queryPublik->rating($request->rating);
        }

        $testimoniPublik = $queryPublik->paginate(9)->withQueryString();
        $testimoniSaya = collect();
        $rataRating = round((float) (Testimoni::disetujui()->avg('rating') ?? 0), 1);
        $totalDisetujui = Testimoni::disetujui()->count();
        $role = 'pengajar';

        return view('testimoni.index', compact(
            'testimoniSaya',
            'testimoniPublik',
            'rataRating',
            'totalDisetujui',
            'role'
        ));
    }
}
