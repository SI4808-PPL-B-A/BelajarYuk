<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class KelasController extends Controller
{
    private const RELATIONS = ['mataPelajaran.jenjang', 'pengajar'];

    /**
     * Tampilkan daftar seluruh kelas beserta mata pelajaran dan pengajarnya.
     *
     * GET /kelas
     */
    public function index(): JsonResponse
    {
        $query = Kelas::with(self::RELATIONS)->orderBy('nama');
        if (auth()->user()->isPengajar()) {
            $query->where('id_pengajar', auth()->id());
        }

        $kelas = $query->get();

        return response()->json($kelas);
    }

    /**
     * Simpan kelas baru.
     *
     * POST /kelas
     */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validateKelas($request);
        if ($request->user()->isPengajar()) {
            $data['id_pengajar'] = $request->user()->id;
        }

        $kelas = Kelas::create($data);
        $kelas->load(self::RELATIONS);

        return response()->json($kelas, 201);
    }

    /**
     * Tampilkan detail satu kelas.
     *
     * GET /kelas/{id}
     */
    public function show(int $id): JsonResponse
    {
        $kelas = Kelas::with(self::RELATIONS)->findOrFail($id);
        $this->pastikanBolehLihat($kelas);

        return response()->json($kelas);
    }

    /**
     * Perbarui seluruh kolom kelas.
     *
     * PUT /kelas/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $kelas = Kelas::findOrFail($id);
        $this->pastikanBolehKelola($kelas);
        $data = $this->validateKelas($request);
        if ($request->user()->isPengajar()) {
            $data['id_pengajar'] = $request->user()->id;
        }

        $kelas->update($data);
        $kelas->load(self::RELATIONS);

        return response()->json($kelas);
    }

    /**
     * Ubah status aktif/nonaktif kelas.
     *
     * PATCH /kelas/{id}/status
     */
    public function toggleStatus(int $id): JsonResponse
    {
        $kelas = Kelas::findOrFail($id);
        $this->pastikanBolehKelola($kelas);
        $kelas->update(['status_aktif' => !$kelas->status_aktif]);
        $statusText = $kelas->status_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return response()->json([
            'message' => "Kelas berhasil {$statusText}.",
            'data'    => $kelas,
        ]);
    }

    /**
     * Nonaktifkan atau hapus kelas sesuai ketentuan sistem.
     * Kelas dengan status aktif akan dinonaktifkan terlebih dahulu.
     *
     * DELETE /kelas/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $kelas = Kelas::findOrFail($id);
        $this->pastikanBolehKelola($kelas);

        if ($kelas->status_aktif) {
            $kelas->update(['status_aktif' => false]);

            return response()->json([
                'message' => 'Kelas berhasil dinonaktifkan.',
                'data'    => $kelas,
            ]);
        }

        $kelas->delete();

        return response()->json(['message' => 'Kelas berhasil dihapus.']);
    }

    /**
     * Validasi payload input untuk penyimpanan dan pembaruan kelas.
     */
    private function validateKelas(Request $request): array
    {
        return $request->validate([
            'nama'         => ['required', 'string', 'max:255'],
            'id_mapel'     => ['required', 'integer', 'exists:mata_pelajaran,id_mapel'],
            'id_pengajar'  => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'pengajar')],
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'kuota'        => ['nullable', 'integer', 'min:1'],
            'status_aktif' => ['boolean'],
        ]);
    }

    private function pastikanBolehKelola(Kelas $kelas): void
    {
        $user = auth()->user();
        if ($user->isAdmin()) {
            return;
        }

        abort_unless($user->isPengajar() && (int) $kelas->id_pengajar === (int) $user->id, 403);
    }

    private function pastikanBolehLihat(Kelas $kelas): void
    {
        $user = auth()->user();
        if ($user->isAdmin() || $user->isSiswa()) {
            return;
        }

        abort_unless($user->isPengajar() && (int) $kelas->id_pengajar === (int) $user->id, 403);
    }
}

