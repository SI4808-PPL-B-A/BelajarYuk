<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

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
        $kelas = Kelas::with(self::RELATIONS)->orderBy('nama')->get();

        return response()->json($kelas);
    }

    /**
     * Simpan kelas baru.
     *
     * POST /kelas
     */
    public function store(Request $request): JsonResponse
    {
        $kelas = Kelas::create($this->validateKelas($request));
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
        $kelas->update($this->validateKelas($request));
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
            'id_pengajar'  => ['required', 'integer', 'exists:users,id'],
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'kuota'        => ['nullable', 'integer', 'min:1'],
            'status_aktif' => ['boolean'],
        ]);
    }
}

